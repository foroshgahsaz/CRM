<div class="ticket-modal" data-ticket-modal @if (! empty($ticketOpen)) data-open="1" @endif hidden>
    <div class="ticket-modal-backdrop" data-close-ticket></div>
    <div class="ticket-modal-card" role="dialog" aria-modal="true" aria-labelledby="ticket-modal-title">
        <div class="ticket-modal-head">
            <h2 id="ticket-modal-title">ثبت درخواست</h2>
            <button type="button" class="ticket-modal-close" data-close-ticket aria-label="بستن">×</button>
        </div>
        <p class="ticket-modal-lead">شماره موبایل، کد تأیید، سپس نام و نام خانوادگی.</p>
        @include('public.partials.ticket-wizard', ['source' => 'home', 'variant' => 'premium'])
    </div>
</div>

@once
    <script>
        (() => {
            const modal = document.querySelector('[data-ticket-modal]');
            if (! modal) {
                return;
            }
            const open = () => {
                modal.hidden = false;
                modal.setAttribute('data-open', '1');
                document.body.classList.add('ticket-modal-open');
            };
            const close = () => {
                modal.hidden = true;
                modal.removeAttribute('data-open');
                document.body.classList.remove('ticket-modal-open');
            };
            document.querySelectorAll('[data-open-ticket]').forEach((el) => {
                el.addEventListener('click', (event) => {
                    event.preventDefault();
                    open();
                });
            });
            modal.querySelectorAll('[data-close-ticket]').forEach((el) => {
                el.addEventListener('click', close);
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && modal.getAttribute('data-open') === '1') {
                    close();
                }
            });
            if (modal.getAttribute('data-open') === '1' || window.location.hash === '#request') {
                open();
            }
        })();
    </script>
@endonce
