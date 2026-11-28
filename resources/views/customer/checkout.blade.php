<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>PayPulse | Review Package</title>

    <link rel="stylesheet" href="{{ asset('css/customer.css') }}?v=5">
</head>

<body>

    <header>
        <div class="brand">Pay<span>Pulse</span></div>
    </header>

    <section class="hero">
        <h1>Review Your Selection</h1>
        <p>Please confirm your WiFi package details.</p>
    </section>

    <main class="container"
          id="payment-page"
          data-payment-status-url="{{ $paymentStatusUrl }}"
          data-payment-created-at="{{ $payment->created_at->timestamp }}">

        <div class="package">

            <h3>{{ $payment->package_name }}</h3>

            <div class="price">
                KES {{ number_format((float) $payment->amount, 2) }}
            </div>

            <p class="duration">
                Access duration: {{ $payment->duration_minutes }} minutes
            </p>

            <p class="duration">
                Phone number: {{ $payment->phone_number }}
            </p>

            @if ($payment->speed_mbps)
                <p class="duration">
                    Speed: {{ $payment->speed_mbps }} Mbps
                </p>
            @endif

            <p class="duration">
                Data allowance:
                {{ $payment->data_limit_mb
                    ? $payment->data_limit_mb . ' MB'
                    : 'Unlimited' }}
            </p>

        </div>

        <div class="notice">

            <strong>Payment Information</strong>

            <p>
                Payment reference:
                <strong>{{ $payment->reference }}</strong>
            </p>

            <p>
                Payment status:
                <strong id="payment-status">
                    {{ ucfirst($payment->status) }}
                </strong>
            </p>

            <p>
                Time waiting:
                <strong id="payment-elapsed">00:00</strong>
            </p>

            <p id="payment-message" aria-live="polite">
                @if ($stkPushAccepted)
                    Your M-Pesa payment request has been accepted.
                    Check your phone for the payment prompt.

                @elseif ($stkPushRejected)
                    Safaricom did not accept the payment request.
                    Please review the payment details.

                @elseif ($stkPushUncertain)
                    We could not determine whether Safaricom received
                    your payment request. Check your phone and payment
                    status before attempting another payment.

                @else
                    Your payment request is being processed.
                    Please wait for confirmation.
                @endif
            </p>

            <p id="payment-receipt" hidden></p>

            <p id="activation-message">
                WiFi access will only be activated after payment
                confirmation.
            </p>

            <button
                type="button"
                id="check-payment-button"
                class="payment-check-button"
            >
                Check Payment Status
            </button>

            <p class="payment-help">
                If the M-Pesa prompt appears on your phone,
                follow the instructions to complete your payment.
                Do not start another payment while this one is pending.
            </p>

        </div>

    </main>

    <footer>
        &copy; {{ date('Y') }} PayPulse. Stay Connected.
    </footer>

    <script>
        const paymentPage = document.getElementById('payment-page');

        const paymentStatusUrl =
            paymentPage.dataset.paymentStatusUrl;

        const paymentCreatedAt =
            Number(paymentPage.dataset.paymentCreatedAt) * 1000;

        const statusElement =
            document.getElementById('payment-status');

        const messageElement =
            document.getElementById('payment-message');

        const receiptElement =
            document.getElementById('payment-receipt');

        const activationElement =
            document.getElementById('activation-message');

        const elapsedElement =
            document.getElementById('payment-elapsed');

        const checkButton =
            document.getElementById('check-payment-button');

        const MAX_AUTOMATIC_CHECKS = 40;
        const POLLING_INTERVAL = 3000;

        let automaticChecks = 0;
        let automaticPolling = true;
        let isChecking = false;
        let timerInterval = null;

        function formatElapsedTime() {

            const elapsedSeconds = Math.max(
                0,
                Math.floor((Date.now() - paymentCreatedAt) / 1000)
            );

            const minutes = Math.floor(elapsedSeconds / 60);
            const seconds = elapsedSeconds % 60;

            return String(minutes).padStart(2, '0')
                + ':'
                + String(seconds).padStart(2, '0');
        }

        function updateElapsedTime() {
            elapsedElement.textContent = formatElapsedTime();
        }

        function stopPaymentChecking() {
            automaticPolling = false;

            if (timerInterval) {
                clearInterval(timerInterval);
                timerInterval = null;
            }

            checkButton.hidden = true;
        }

        function handlePaymentResult(data, manualCheck = false) {

            statusElement.textContent =
                data.status.charAt(0).toUpperCase()
                + data.status.slice(1);

            messageElement.textContent = data.message;

            if (data.receipt) {
                receiptElement.hidden = false;
                receiptElement.textContent =
                    'M-Pesa receipt: ' + data.receipt;
            }

            if (data.status === 'paid') {

                if (data.activation_status === 'activated') {
                    activationElement.textContent =
                        'Your WiFi access is active.';
                } else {
                    activationElement.textContent =
                        'Payment confirmed. WiFi activation is pending.';
                }

                stopPaymentChecking();
                return;
            }

            if (data.status === 'failed') {

                activationElement.textContent =
                    'WiFi access has not been activated.';

                stopPaymentChecking();
                return;
            }

            if (data.status === 'pending' && manualCheck) {

                messageElement.textContent =
                    'Payment is still awaiting confirmation. '
                    + 'Check your phone for the M-Pesa prompt. '
                    + 'Please do not initiate another payment yet.';
            }
        }

        async function checkPaymentStatus(manualCheck = false) {

            if (isChecking) {
                return;
            }

            if (!manualCheck && !automaticPolling) {
                return;
            }

            isChecking = true;

            checkButton.disabled = true;
            checkButton.textContent = 'Checking...';

            if (!manualCheck) {
                automaticChecks++;
            }

            try {

                const response = await fetch(paymentStatusUrl, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json'
                    },
                    cache: 'no-store'
                });

                if (!response.ok) {
                    throw new Error('Unable to retrieve payment status.');
                }

                const data = await response.json();

                handlePaymentResult(data, manualCheck);

                if (
                    data.status === 'pending'
                    && !manualCheck
                    && automaticChecks >= MAX_AUTOMATIC_CHECKS
                ) {

                    automaticPolling = false;

                    messageElement.textContent =
                        'Your payment is still awaiting confirmation. '
                        + 'Automatic checking has stopped. '
                        + 'Use the button below to check again. '
                        + 'Do not start another payment while this one is pending.';
                }

            } catch (error) {

                messageElement.textContent =
                    'Unable to refresh payment status. '
                    + 'Please check your connection and try again manually.';

                if (
                    !manualCheck
                    && automaticChecks >= MAX_AUTOMATIC_CHECKS
                ) {
                    automaticPolling = false;
                }

            } finally {

                isChecking = false;

                if (!checkButton.hidden) {
                    checkButton.disabled = false;
                    checkButton.textContent = 'Check Payment Status';
                }
            }

            if (automaticPolling && !manualCheck) {
                setTimeout(() => checkPaymentStatus(false), POLLING_INTERVAL);
            }
        }

        checkButton.addEventListener('click', function () {
            checkPaymentStatus(true);
        });

        updateElapsedTime();

        timerInterval = setInterval(updateElapsedTime, 1000);

        checkPaymentStatus(false);
    </script>

</body>
</html>
