@if (session('status'))
    <div class="toast-container position-fixed top-0 end-0 p-3 app-toast-layer">
        <div
            id="app-toast"
            class="toast app-toast {{ session('status_level') === 'warning' ? 'is-warning' : 'is-success' }}"
            role="status"
            aria-live="polite"
            data-bs-autohide="true"
            data-bs-delay="4200"
        >
            <div class="d-flex align-items-start gap-2">
                <i class="fa-solid {{ session('status_level') === 'warning' ? 'fa-triangle-exclamation' : 'fa-circle-check' }} mt-1" aria-hidden="true"></i>
                <div class="toast-body p-0">{{ session('status') }}</div>
                <button
                    class="btn-close {{ session('status_level') === 'warning' ? '' : 'btn-close-white' }} ms-auto"
                    type="button"
                    data-bs-dismiss="toast"
                    aria-label="Close"
                ></button>
            </div>
        </div>
    </div>
@endif
