@php($locale = app()->getLocale())
@php($deadlineDays = config('invoice.request_deadline_days'))
@php($inputClass = 'mt-1 block w-full rounded-lg border border-slate-300 px-3 py-2 text-slate-900 shadow-sm focus:border-teal-600 focus:outline-none focus:ring-2 focus:ring-teal-600')

<div class="space-y-6">
    @if ($requestedAt !== null)
        @if ($submittedEmail !== '')
            <div role="status" class="rounded-xl border border-teal-200 bg-teal-50 p-5 text-sm text-teal-950">
                <h2 class="text-lg font-semibold">{{ __('checkout.invoice.sent_title') }}</h2>
                <p class="mt-2">{{ __('checkout.invoice.sent_body', ['code' => $order->booking_code, 'email' => $submittedEmail]) }}</p>
            </div>
        @else
            <div role="status" class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-700">
                <h2 class="text-lg font-semibold text-slate-900">{{ __('checkout.invoice.requested_title') }}</h2>
                <p class="mt-2">{{ __('checkout.invoice.requested_body', ['date' => $requestedAt->copy()->locale($locale)->isoFormat('LL')]) }}</p>
            </div>
        @endif
    @else
        <section class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-700" aria-label="{{ __('checkout.invoice.info_title') }}">
            <h2 class="text-base font-semibold text-slate-900">{{ __('checkout.invoice.info_title') }}</h2>
            <p class="mt-2">{{ __('checkout.invoice.taxes_note') }}</p>
            <p class="mt-2">
                {{ $deadlineDays === null
                    ? __('checkout.invoice.deadline_unknown')
                    : __('checkout.invoice.deadline_days', ['days' => $deadlineDays]) }}
            </p>
            <p class="mt-2">{{ __('checkout.invoice.manual_note') }}</p>
        </section>

        <form wire:submit="submit" class="space-y-5" novalidate>
            <div>
                <label for="invoice-legal-name" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.legal_name') }}</label>
                <input
                    id="invoice-legal-name"
                    type="text"
                    wire:model="legalName"
                    autocomplete="organization"
                    maxlength="255"
                    required
                    @error('legalName') aria-invalid="true" aria-describedby="invoice-legal-name-hint invoice-legal-name-error" @else aria-describedby="invoice-legal-name-hint" @enderror
                    class="{{ $inputClass }}"
                >
                <p id="invoice-legal-name-hint" class="mt-1 text-xs text-slate-500">{{ __('checkout.invoice.hints.legal_name') }}</p>
                @error('legalName')
                    <p id="invoice-legal-name-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="invoice-rfc" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.rfc') }}</label>
                <input
                    id="invoice-rfc"
                    type="text"
                    wire:model="rfc"
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    maxlength="13"
                    required
                    @error('rfc') aria-invalid="true" aria-describedby="invoice-rfc-hint invoice-rfc-error" @else aria-describedby="invoice-rfc-hint" @enderror
                    class="{{ $inputClass }} font-mono uppercase"
                >
                <p id="invoice-rfc-hint" class="mt-1 text-xs text-slate-500">{{ __('checkout.invoice.hints.rfc') }}</p>
                @error('rfc')
                    <p id="invoice-rfc-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="invoice-tax-regime" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.tax_regime') }}</label>
                <select
                    id="invoice-tax-regime"
                    wire:model="taxRegime"
                    required
                    @error('taxRegime') aria-invalid="true" aria-describedby="invoice-tax-regime-error" @enderror
                    class="{{ $inputClass }}"
                >
                    <option value="">{{ __('checkout.invoice.fields.select') }}</option>
                    @foreach (config('invoice.tax_regimes') as $code => $name)
                        <option value="{{ $code }}">{{ $code }} · {{ $name }}</option>
                    @endforeach
                </select>
                @error('taxRegime')
                    <p id="invoice-tax-regime-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="invoice-postal-code" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.postal_code') }}</label>
                <input
                    id="invoice-postal-code"
                    type="text"
                    inputmode="numeric"
                    pattern="[0-9]{5}"
                    wire:model="postalCode"
                    autocomplete="postal-code"
                    maxlength="5"
                    required
                    @error('postalCode') aria-invalid="true" aria-describedby="invoice-postal-code-hint invoice-postal-code-error" @else aria-describedby="invoice-postal-code-hint" @enderror
                    class="{{ $inputClass }}"
                >
                <p id="invoice-postal-code-hint" class="mt-1 text-xs text-slate-500">{{ __('checkout.invoice.hints.postal_code') }}</p>
                @error('postalCode')
                    <p id="invoice-postal-code-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="invoice-cfdi-use" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.cfdi_use') }}</label>
                <select
                    id="invoice-cfdi-use"
                    wire:model="cfdiUse"
                    required
                    @error('cfdiUse') aria-invalid="true" aria-describedby="invoice-cfdi-use-error" @enderror
                    class="{{ $inputClass }}"
                >
                    <option value="">{{ __('checkout.invoice.fields.select') }}</option>
                    @foreach (config('invoice.cfdi_uses') as $code => $name)
                        <option value="{{ $code }}">{{ $code }} · {{ $name }}</option>
                    @endforeach
                </select>
                @error('cfdiUse')
                    <p id="invoice-cfdi-use-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="invoice-email" class="block text-sm font-medium text-slate-700">{{ __('checkout.invoice.fields.email') }}</label>
                <input
                    id="invoice-email"
                    type="email"
                    wire:model="invoiceEmail"
                    autocomplete="email"
                    maxlength="255"
                    required
                    @error('invoiceEmail') aria-invalid="true" aria-describedby="invoice-email-hint invoice-email-error" @else aria-describedby="invoice-email-hint" @enderror
                    class="{{ $inputClass }}"
                >
                <p id="invoice-email-hint" class="mt-1 text-xs text-slate-500">{{ __('checkout.invoice.hints.email') }}</p>
                @error('invoiceEmail')
                    <p id="invoice-email-error" class="mt-1 text-sm text-red-600" role="alert">{{ $message }}</p>
                @enderror
            </div>

            @error('invoice')
                <div class="rounded-lg border border-red-300 bg-red-50 p-4 text-sm text-red-900" role="alert">{{ $message }}</div>
            @enderror

            <button
                type="submit"
                wire:loading.attr="disabled"
                wire:target="submit"
                class="w-full rounded-md bg-teal-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-teal-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600"
            >
                {{ __('checkout.invoice.submit') }}
            </button>
        </form>
    @endif
</div>
