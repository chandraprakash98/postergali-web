<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerCredit;
use App\Models\CreditLedger;
use App\Models\Job;
use App\Models\Offer;
use App\Models\PaymentTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPDFInstance;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class InvoiceService
{
    /**
     * Resolve Customer by PosterGali ID (customer_id) or Mobile number.
     *
     * @throws NotFoundHttpException
     */
    public function resolveCustomer(?string $mobile = null, ?string $customerId = null): Customer
    {
        if (!empty($customerId)) {
            $customer = Customer::where('customer_id', trim($customerId))->first();
            if ($customer) {
                return $customer;
            }
        }

        if (!empty($mobile)) {
            $customer = Customer::whereIn('mobile', $this->mobileCandidates($mobile))->first();
            if ($customer) {
                return $customer;
            }
        }

        if (!empty($mobile) && empty($customerId)) {
            throw new NotFoundHttpException('Customer not found for the provided mobile number.');
        }

        if (empty($mobile) && !empty($customerId)) {
            throw new NotFoundHttpException('Customer not found for the provided PosterGali ID.');
        }

        throw new NotFoundHttpException('Customer not found for the provided mobile number or PosterGali ID.');
    }

    /**
     * Find the business name on the most recently created job or offer for a customer.
     *
     * @throws NotFoundHttpException
     */
    public function latestPosterBusinessName(?string $mobile = null, ?string $customerId = null): ?string
    {
        if (!empty($customerId)) {
            $customer = Customer::where('customer_id', trim($customerId))->first();
            if (!$customer) {
                throw new NotFoundHttpException('Customer not found for the provided PosterGali ID.');
            }

            $mobile = $customer->mobile;
        }

        if (empty($mobile)) {
            throw new NotFoundHttpException('Mobile number or PosterGali ID is required.');
        }

        $mobileCandidates = $this->mobileCandidates($mobile);
        $job = Job::query()
            ->whereIn('phone_number', $mobileCandidates)
            ->whereRaw("TRIM(business_name) <> ''")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first(['business_name', 'created_at']);
        $offer = Offer::query()
            ->whereIn('mobile_number', $mobileCandidates)
            ->whereRaw("TRIM(business_name) <> ''")
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->first(['business_name', 'created_at']);

        if (!$job) {
            return $offer?->business_name;
        }

        if (
            !$offer
            || ($job->created_at && (!$offer->created_at || $job->created_at->greaterThanOrEqualTo($offer->created_at)))
        ) {
            return $job->business_name;
        }

        return $offer->business_name;
    }

    /**
     * Return common stored formats for an Indian mobile number.
     *
     * @return list<string>
     */
    private function mobileCandidates(string $mobile): array
    {
        $digits = preg_replace('/[^0-9]/', '', $mobile);
        $candidates = [$digits];

        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $candidates[] = substr($digits, 2);
        }
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $candidates[] = substr($digits, 1);
        }
        if (strlen($digits) === 10) {
            $candidates[] = '91' . $digits;
            $candidates[] = '0' . $digits;
        }

        return array_values(array_unique($candidates));
    }

    /**
     * Find a specific or latest successful Razorpay or Apple IAP PaymentTransaction for a customer.
     *
     * @throws NotFoundHttpException
     */
    public function findPaymentTransaction(Customer $customer, ?string $transactionId = null): PaymentTransaction
    {
        $query = PaymentTransaction::where('customer_id', $customer->customer_id)
            ->where('status', PaymentTransaction::STATUS_SUCCESS)
            ->with(['creditPack', 'customer']);

        if (!empty($transactionId)) {
            $query->where(function ($q) use ($transactionId) {
                $q->where('transaction_uuid', $transactionId)
                  ->orWhere('provider_transaction_id', $transactionId)
                  ->orWhere('provider_order_id', $transactionId)
                  ->orWhere('provider_payment_id', $transactionId);
            });
        } else {
            $query->orderByDesc('paid_at')->orderByDesc('id');
        }

        $transaction = $query->first();

        if (!$transaction) {
            throw new NotFoundHttpException('No successful Razorpay or Apple IAP payment transactions found for this customer.');
        }

        return $transaction;
    }

    /**
     * Generate Production-Ready PDF Tax Invoice for a Razorpay or Apple IAP credit top-up.
     *
     * @throws NotFoundHttpException
     */
    public function generateCreditTransactionInvoicePdf(
        ?string $mobile = null,
        ?string $customerId = null,
        ?string $transactionId = null
    ): array {
        $customer = $this->resolveCustomer($mobile, $customerId);
        $transaction = $this->findPaymentTransaction($customer, $transactionId);

        $credit = CustomerCredit::where('customer_id', $customer->customer_id)->first();
        $creditBalance = $credit ? (float) $credit->balance : 0.00;

        $amount = (float) $transaction->amount;
        // Standard digital services GST in India (18% inclusive)
        $taxableAmount = round($amount / 1.18, 2);
        $totalTax = round($amount - $taxableAmount, 2);
        $cgst = round($totalTax / 2, 2);
        $sgst = round($totalTax - $cgst, 2);

        $paidDate = $transaction->paid_at ?? $transaction->created_at ?? now();
        $invoiceNumber = 'INV-' . ($transaction->payment_provider === PaymentTransaction::PROVIDER_APPLE_IAP ? 'IAP' : 'RZP')
            . '-' . $paidDate->format('Ymd') . '-' . strtoupper(substr(str_replace('-', '', $transaction->transaction_uuid), 0, 6));

        $packTitle = $transaction->creditPack?->name ?? $transaction->creditPack?->plan_title ?? 'Credit Pack';
        $packCode = $transaction->creditPack?->pack_code ?? $transaction->creditPack?->plan_code ?? 'credits';
        $businessName = trim((string) $this->latestPosterBusinessName(mobile: $customer->mobile));
        if ($businessName === '') {
            $businessName = trim((string) $transaction->gstbusinessname);
        }

        $invoiceData = [
            'invoice_number' => $invoiceNumber,
            'issue_date' => $paidDate->format('d M Y'),
            'paid_at' => $paidDate->format('d M Y, h:i A'),
            'customer' => $customer,
            'business_name' => $businessName !== '' ? $businessName : null,
            'credit_balance' => $creditBalance,
            'transaction' => $transaction,
            'pack_title' => $packTitle,
            'pack_code' => $packCode,
            'credits_granted' => $transaction->credits_to_add,
            'taxable_amount' => $taxableAmount,
            'cgst' => $cgst,
            'sgst' => $sgst,
            'total_amount' => $amount,
            'company' => [
                'name' => 'UnityGrid Private Limited',
                'tagline' => 'Apni Gali mein sab milta hai',
                'support_email' => 'contact@postergali.com',
                'support_phone' => '+918149624125',
                'website' => url('/'),
                'address' => 'R 202 ROSELAND RESIDENCY, GATE NO4, PIMPLE SAUDAGAR, Sangavi, Pune, Pune City, Maharashtra, India, 411027',
                'gstin' => '27AADCU9540M1ZR',
                'logo' => public_path('images/primarylogo.png'),
            ],
        ];

        /** @var DomPDFInstance $pdf */
        $pdf = Pdf::loadView('invoices.credit_transaction_invoice', $invoiceData);
        $pdf->setPaper('a4', 'portrait');

        $filename = 'invoice_' . $customer->customer_id . '_' . strtolower($transaction->payment_provider) . '_' . $paidDate->format('Ymd_His') . '.pdf';

        return [
            'pdf' => $pdf,
            'filename' => $filename,
            'customer' => $customer,
            'transaction' => $transaction,
        ];
    }

    /**
     * Generate an invoice for a verified wallet top-up referenced by a customer's ledger entry.
     *
     * @throws NotFoundHttpException
     */
    public function generateCreditLedgerInvoicePdf(string $mobile, int $ledgerId): array
    {
        $customer = $this->resolveCustomer($mobile);
        $ledgerEntry = CreditLedger::query()
            ->where('id', $ledgerId)
            ->where('customer_id', $customer->customer_id)
            ->first();

        if (!$ledgerEntry) {
            throw new NotFoundHttpException('Credit ledger entry not found for the provided mobile number.');
        }

        return $this->generateCreditLedgerInvoiceForEntry($customer, $ledgerEntry);
    }

    /**
     * Generate an invoice for a verified wallet top-up referenced by ledger UUID and customer ID.
     *
     * @throws NotFoundHttpException
     */
    public function generateCreditLedgerInvoiceByUuid(string $customerId, string $ledgerUuid): array
    {
        $customer = $this->resolveCustomer(customerId: $customerId);
        $ledgerEntry = CreditLedger::query()
            ->where('ledger_uuid', $ledgerUuid)
            ->where('customer_id', $customer->customer_id)
            ->first();

        if (!$ledgerEntry) {
            throw new NotFoundHttpException('Credit ledger entry not found for the provided customer ID.');
        }

        return $this->generateCreditLedgerInvoiceForEntry($customer, $ledgerEntry);
    }

    private function generateCreditLedgerInvoiceForEntry(Customer $customer, CreditLedger $ledgerEntry): array
    {
        if (
            $ledgerEntry->entry_type !== CreditLedger::TYPE_CREDIT
            || $ledgerEntry->transaction_category !== CreditLedger::CATEGORY_WALLET_TOPUP
            || !$ledgerEntry->payment_transaction_id
        ) {
            throw new NotFoundHttpException('The selected credit ledger entry is not a credit purchase.');
        }

        $transaction = PaymentTransaction::query()
            ->where('id', $ledgerEntry->payment_transaction_id)
            ->where('customer_id', $customer->customer_id)
            ->where('status', PaymentTransaction::STATUS_SUCCESS)
            ->where('verification_status', PaymentTransaction::VERIFICATION_VERIFIED)
            ->first();

        if (!$transaction) {
            throw new NotFoundHttpException('No verified payment transaction was found for this credit ledger entry.');
        }

        return $this->generateCreditTransactionInvoicePdf(
            mobile: $customer->mobile,
            customerId: $customer->customer_id,
            transactionId: $transaction->transaction_uuid,
        );
    }

    /**
     * Fetch customer, verify payments, build invoice payload, and render PDF dynamically (for posting checkout payments).
     *
     * @throws NotFoundHttpException
     */
    public function generateCustomerInvoicePdf(?string $mobile = null, ?string $customerId = null): array
    {
        $customer = $this->resolveCustomer($mobile, $customerId);

        /** @var Collection $payments */
        $payments = $customer->payments()
            ->with(['job', 'offer'])
            ->orderByDesc('created_at')
            ->get();

        if ($payments->isEmpty()) {
            throw new NotFoundHttpException('No payment records found for this customer.');
        }

        $credit = CustomerCredit::where('customer_id', $customer->customer_id)->first();
        $creditBalance = $credit ? (float) $credit->balance : 0.00;

        $totalAmount = 0.00;
        $totalRazorpay = 0.00;
        $totalCredit = 0.00;

        foreach ($payments as $payment) {
            $totalAmount = (float) bcadd(
                number_format($totalAmount, 2, '.', ''),
                number_format((float) ($payment->total_amount ?? $payment->amount ?? 0), 2, '.', ''),
                2
            );
            $totalRazorpay = (float) bcadd(
                number_format($totalRazorpay, 2, '.', ''),
                number_format((float) ($payment->razorpay_amount ?? 0), 2, '.', ''),
                2
            );
            $totalCredit = (float) bcadd(
                number_format($totalCredit, 2, '.', ''),
                number_format((float) ($payment->credit_amount ?? 0), 2, '.', ''),
                2
            );
        }

        $gstTransaction = $customer->paymentTransactions()
            ->where(function ($query) {
                $query->whereNotNull('gstnum')
                    ->orWhereNotNull('gstbusinessname');
            })
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->first();

        $gstBusinessName = trim((string) ($gstTransaction?->gstbusinessname ?? ''));
        $businessName = $gstBusinessName !== ''
            ? $gstBusinessName
            : $this->latestPosterBusinessName(mobile: $customer->mobile);

        $invoiceData = [
            'invoice_number' => 'INV-' . $customer->customer_id . '-' . date('YmdHis'),
            'generated_at' => now()->format('d M Y, h:i A'),
            'issue_date' => now()->format('d M Y'),
            'customer' => $customer,
            'business_name' => $businessName,
            'gst_details' => [
                'gstnum' => $gstTransaction?->gstnum,
                'gstbusinessname' => $gstTransaction?->gstbusinessname,
            ],
            'credit_balance' => $creditBalance,
            'payments' => $payments,
            'totals' => [
                'total_amount' => number_format($totalAmount, 2, '.', ''),
                'total_razorpay' => number_format($totalRazorpay, 2, '.', ''),
                'total_credit' => number_format($totalCredit, 2, '.', ''),
                'count' => $payments->count(),
            ],
            'company' => [
                'name' => 'UnityGrid Private Limited',
                'tagline' => 'Apni Gali mein sab milta hai',
                'support_email' => 'contact@postergali.com',
                'support_phone' => '+918149624125',
                'website' => url('/'),
                'address' => 'R 202 ROSELAND RESIDENCY, GATE NO4, PIMPLE SAUDAGAR, Sangavi, Pune, Pune City, Maharashtra, India, 411027',
                'gstin' => '27AADCU9540M1ZR',
                'logo' => public_path('images/primarylogo.png'),
            ],
        ];

        /** @var DomPDFInstance $pdf */
        $pdf = Pdf::loadView('invoices.customer_invoice', $invoiceData);
        $pdf->setPaper('a4', 'portrait');

        $filename = 'invoice_' . $customer->customer_id . '_' . date('Ymd_His') . '.pdf';

        return [
            'pdf' => $pdf,
            'filename' => $filename,
            'customer' => $customer,
            'total_payments' => $payments->count(),
        ];
    }
}
