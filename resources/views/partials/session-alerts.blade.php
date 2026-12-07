@foreach (['success', 'error'] as $type)
    @if (session($type))
        <div class="session_alert" role="{{ $type === 'error' ? 'alert' : 'status' }}">
            <i class="fa-solid {{ $type === 'error' ? 'fa-circle-info' : 'fa-circle-check' }}" aria-hidden="true"></i>
            <span>{{ session($type) }}</span>
            <button type="button" class="session_alert_close" aria-label="Fermer">&times;</button>
        </div>
    @endif
@endforeach

@once
    <style>
        .session_alert {
            position: fixed;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            z-index: 10000;
            display: flex;
            align-items: center;
            gap: .6rem;
            min-width: 280px;
            max-width: min(90vw, 720px);
            margin-top: .75rem;
            padding: .85rem 1.1rem;
            border: 1px solid #a7f3d0;
            border-radius: 8px;
            background: #d1fae5;
            color: #065f46;
            font-weight: 500;
            box-shadow: 0 6px 18px rgba(6, 95, 70, .18);
            transition: opacity .5s ease;
        }

        .session_alert + .session_alert {
            margin-top: 4.5rem;
        }

        .session_alert span {
            flex: 1;
        }

        .session_alert_close {
            border: 0;
            background: transparent;
            color: inherit;
            font-size: 1.3rem;
            line-height: 1;
            cursor: pointer;
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.session_alert').forEach((alertBox) => {
                const remove = () => {
                    alertBox.style.opacity = '0';
                    setTimeout(() => alertBox.remove(), 500);
                };

                alertBox.querySelector('.session_alert_close')?.addEventListener('click', remove);
                setTimeout(remove, 6000);
            });
        });
    </script>
@endonce
