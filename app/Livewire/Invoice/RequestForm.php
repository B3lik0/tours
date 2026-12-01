<?php

namespace App\Livewire\Invoice;

use App\Models\Order;
use App\Services\Invoice\InvoiceRequest;
use App\Services\Invoice\InvoiceRequestData;
use App\Services\Invoice\InvoiceRequestException;
use App\Services\Invoice\RfcValidator;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class RequestForm extends Component
{
    private const ATTEMPTS_PER_ORDER = 5;

    private const ATTEMPTS_PER_IP = 15;

    private const DECAY_SECONDS = 3600;

    #[Locked]
    public Order $order;

    public string $legalName = '';

    public string $rfc = '';

    public string $taxRegime = '';

    public string $postalCode = '';

    public string $cfdiUse = '';

    public string $invoiceEmail = '';

    /** Set only after a successful request; drives the on-screen confirmation. */
    public string $submittedEmail = '';

    public function mount(Order $order): void
    {
        $this->order = $order;
        $this->invoiceEmail = (string) $order->contact_email;
    }

    public function submit(InvoiceRequest $invoices): void
    {
        $this->submittedEmail = '';
        $this->resetErrorBag();

        $order = $this->order->fresh() ?? $this->order;

        if ($order->invoice_requested_at !== null) {
            $this->clearFiscalFields();

            return;
        }

        if (! $invoices->available($order)) {
            $this->addError('invoice', __('checkout.invoice.errors.unavailable'));

            return;
        }

        if ($this->tooManyAttempts($order)) {
            $this->addError('invoice', __('checkout.invoice.errors.rate_limited'));

            return;
        }

        $this->rfc = RfcValidator::normalize($this->rfc);

        $this->validate($this->rules(), $this->messages());

        try {
            $invoices->submit($order, new InvoiceRequestData(
                legalName: trim($this->legalName),
                rfc: $this->rfc,
                taxRegimeCode: $this->taxRegime,
                postalCode: $this->postalCode,
                cfdiUseCode: $this->cfdiUse,
                email: trim($this->invoiceEmail),
            ));
        } catch (InvoiceRequestException $exception) {
            if ($exception->alreadyRequested) {
                $this->clearFiscalFields();

                return;
            }

            // Keep the fields so the traveler can retry without retyping.
            $this->addError('invoice', __('checkout.invoice.errors.failed'));

            return;
        }

        $this->submittedEmail = trim($this->invoiceEmail);
        $this->clearFiscalFields();
    }

    public function render(): View
    {
        $order = $this->order->fresh() ?? $this->order;

        return view('livewire.invoice.request-form', [
            'order' => $order,
            'requestedAt' => $order->invoice_requested_at,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(): array
    {
        return [
            'legalName' => ['required', 'string', 'max:255'],
            'rfc' => [
                'required',
                'string',
                'max:13',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! RfcValidator::isValid((string) $value)) {
                        $fail(__('checkout.invoice.errors.rfc'));
                    }
                },
            ],
            'taxRegime' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('invoice.tax_regimes'))),
            ],
            'postalCode' => ['required', 'string', 'regex:/^[0-9]{5}$/'],
            'cfdiUse' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('invoice.cfdi_uses'))),
            ],
            'invoiceEmail' => ['required', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messages(): array
    {
        return [
            'legalName.required' => __('checkout.invoice.errors.legal_name'),
            'legalName.max' => __('checkout.invoice.errors.legal_name'),
            'rfc.required' => __('checkout.invoice.errors.rfc'),
            'rfc.max' => __('checkout.invoice.errors.rfc'),
            'taxRegime.required' => __('checkout.invoice.errors.tax_regime'),
            'taxRegime.in' => __('checkout.invoice.errors.tax_regime'),
            'postalCode.required' => __('checkout.invoice.errors.postal_code'),
            'postalCode.regex' => __('checkout.invoice.errors.postal_code'),
            'cfdiUse.required' => __('checkout.invoice.errors.cfdi_use'),
            'cfdiUse.in' => __('checkout.invoice.errors.cfdi_use'),
            'invoiceEmail.required' => __('checkout.invoice.errors.email'),
            'invoiceEmail.email' => __('checkout.invoice.errors.email'),
            'invoiceEmail.max' => __('checkout.invoice.errors.email'),
        ];
    }

    private function tooManyAttempts(Order $order): bool
    {
        $limits = [
            'invoice-request:order:'.$order->id => self::ATTEMPTS_PER_ORDER,
            'invoice-request:ip:'.request()->ip() => self::ATTEMPTS_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                return true;
            }
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::hit($key, self::DECAY_SECONDS);
        }

        return false;
    }

    private function clearFiscalFields(): void
    {
        $this->reset('legalName', 'rfc', 'taxRegime', 'postalCode', 'cfdiUse');
    }
}
