<div {!! $htmlAttributes !!}>
    <div class="card">
        <div class="card-body">
            <h2 class="mb-3">{{ __('Select Your Customer') }}</h2>

            <x-site.data-table-wrapper id="select-customer-table">
                <table class="table table-bordered table-striped table-hover" id="select-customer-table">
                    <thead>
                        <tr>
                            <th>{{ __('Customer Code') }}</th>
                            <th>{{ __('Customer Name') }}</th>
                            <th>{{ __('Billing Address') }}</th>
                            <th class="text-center">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            <tr>
                                <td>{{ $customer->customer_code }}</td>
                                <td>
                                    {{ $customer->customer_name }}
                                    @if ($customer->id == $contact->active_customer_id)
                                        <span class="badge badge-success">{{ __('Current') }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ collect([$customer->address_1, $customer->address_2, $customer->address_3])
                                        ->filter()
                                        ->push(collect([$customer->city, $customer->state, $customer->zip_code])->filter()->implode(' '))
                                        ->filter()
                                        ->implode(', ') }}
                                </td>
                                <td class="text-center">
                                    <form method="post"
                                        class="select-customer-form"
                                        action="{{ route('frontend.customer-selection.select') }}">
                                        @csrf
                                        <input type="hidden" name="customer_id" value="{{ $customer->id }}">
                                        <button type="submit"
                                            class="btn btn-primary btn-sm select-customer-btn"
                                            @disabled($customer->id == $contact->active_customer_id)>
                                            <span class="select-customer-btn-label">{{ __('Select') }}</span>
                                            <span class="select-customer-btn-spinner d-none">
                                                <span class="spinner-border spinner-border-sm" role="status"
                                                    aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center py-4">
                                    {{ __('No customers are assigned to your customer group. Please contact the site administrator.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </x-site.data-table-wrapper>
        </div>
    </div>
</div>

@pushonce('footer-script')
    <script>
        $(document).ready(function () {
            $(document).on('submit', '.select-customer-form', function () {
                const form = $(this);

                if (form.data('submitting')) {
                    return false;
                }

                form.data('submitting', true);

                const button = form.find('.select-customer-btn');

                button.prop('disabled', true);
                form.find('.select-customer-btn-label').addClass('d-none');
                form.find('.select-customer-btn-spinner').removeClass('d-none');

                $('.select-customer-form').not(form).each(function () {
                    $(this).find('.select-customer-btn').prop('disabled', true);
                });
            });
        });
    </script>
@endpushonce
