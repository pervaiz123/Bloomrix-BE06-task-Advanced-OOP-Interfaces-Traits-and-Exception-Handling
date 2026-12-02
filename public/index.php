<?php

declare(strict_types=1);

// Start a secure session for temporary payment history and messages.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BE06_PAYMENT_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

// Load classes using Composer PSR-4 autoloading.
require_once dirname(__DIR__) . '/vendor/autoload.php';

use BloomRix\BE06\Exceptions\InvalidPaymentAmountException;
use BloomRix\BE06\Exceptions\PaymentFailedException;
use BloomRix\BE06\Exceptions\UnsupportedPaymentMethodException;
use BloomRix\BE06\Factories\PaymentMethodFactory;
use BloomRix\BE06\Services\PaymentService;

/**
 * Escape values before displaying them in HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Read a string value from an input array safely.
 */
function inputString(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

/**
 * Generate or retrieve the session CSRF token.
 */
function csrfToken(): string
{
    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Save a one-time message for the next page request.
 */
function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Redirect after processing a form submission.
 */
function redirectToIndex(): never
{
    header('Location: index.php', true, 303);
    exit;
}

// Allow only the HTTP methods used by this application.
$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

if (!in_array($requestMethod, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

// Initialize the payment factory and available methods.
$paymentFactory = new PaymentMethodFactory();
$availableMethods = $paymentFactory->getAvailableMethods();

// Retrieve the latest temporary payment message.
$flashMessage = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message']);

// Keep a limited payment history in the current session.
if (
    !isset($_SESSION['payment_history'])
    || !is_array($_SESSION['payment_history'])
) {
    $_SESSION['payment_history'] = [];
}

$paymentHistory = $_SESSION['payment_history'];

/**
 * Process payment submissions.
 */
if ($requestMethod === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;

    // Verify that the form was submitted from this application session.
    if (
        !is_string($submittedToken)
        || !hash_equals(csrfToken(), $submittedToken)
    ) {
        setFlashMessage(
            'error',
            'Your session expired or the request was invalid. Please try again.'
        );

        redirectToIndex();
    }

    $action = strtolower(inputString($_POST, 'action'));

    if ($action !== 'process_payment') {
        setFlashMessage(
            'error',
            'Invalid request. Please try again.'
        );

        redirectToIndex();
    }

    $methodKey = inputString($_POST, 'payment_method');
    $amountInput = inputString($_POST, 'amount');

    // Mark the request as processing until the operation finishes.
    $_SESSION['payment_in_progress'] = true;

    try {
        // Validate the submitted amount before creating a payment.
        if ($amountInput === '' || !is_numeric($amountInput)) {
            throw new InvalidPaymentAmountException(
                'Enter a valid payment amount.'
            );
        }

        $amount = (float) $amountInput;

        // The factory selects an implementation of PaymentInterface.
        $paymentMethod = $paymentFactory->create($methodKey);

        // Inject the selected payment implementation into the service.
        $paymentService = new PaymentService($paymentMethod);

        // All payment methods are processed through the same service.
        $result = $paymentService->processPayment($amount);

        // Store only the payment result details in the current session.
        array_unshift(
            $paymentHistory,
            $result->toArray()
        );

        // Keep the most recent ten payment records.
        $_SESSION['payment_history'] = array_slice(
            $paymentHistory,
            0,
            10
        );

        setFlashMessage(
            'success',
            'Payment processed successfully. Reference: '
            . $result->getReference()
        );
    } catch (InvalidPaymentAmountException $exception) {
        setFlashMessage('error', $exception->getMessage());
    } catch (UnsupportedPaymentMethodException $exception) {
        setFlashMessage('error', $exception->getMessage());
    } catch (PaymentFailedException $exception) {
        setFlashMessage('error', $exception->getMessage());
    } catch (Throwable $exception) {
        error_log($exception->getMessage());

        setFlashMessage(
            'error',
            'An unexpected error occurred while processing the payment.'
        );
    } finally {
        // Always clear the processing state, whether payment succeeds or fails.
        unset($_SESSION['payment_in_progress']);
    }

    redirectToIndex();
}

// Refresh history after handling the request.
$paymentHistory = $_SESSION['payment_history'];

$csrfToken = csrfToken();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="A PHP object-oriented payment processing application.">

    <title>PayFlow | Payment Processing</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <header class="topbar">

        <div class="topbar-inner">

            <a href="index.php" class="brand">

                <span class="brand-mark">P</span>

                <span class="brand-copy">
                    <strong>PayFlow</strong>
                    <small>Payment Processing</small>
                </span>

            </a>

            <span class="environment-label">
                Demo Environment
            </span>

        </div>

    </header>

    <main class="container">

        <section class="welcome-section">

            <div>
                <p class="eyebrow">PAYMENT MANAGEMENT</p>

                <h1>Process a payment.</h1>

                <p class="welcome-text">
                    Select a payment method and enter an amount
                    to process a transaction.
                </p>
            </div>

            <div class="secure-label">
                <span class="secure-dot"></span>
                Session protected
            </div>

        </section>

        <?php if (is_array($flashMessage)): ?>

            <div class="alert alert-<?= e($flashMessage['type'] ?? 'info') ?>">
                <?= e($flashMessage['message'] ?? '') ?>
            </div>

        <?php endif; ?>

        <section class="demo-notice">
            <strong>Simulation mode</strong>
            <p>
                Payments are simulated for demonstration purposes.
                No real card charges or bank transfers are made.
            </p>
        </section>

        <section class="content-grid">

            <article class="panel payment-panel">

                <div class="panel-heading">

                    <div>
                        <p class="eyebrow">NEW TRANSACTION</p>
                        <h2>Payment details</h2>
                    </div>

                    <span class="heading-icon">↗</span>

                </div>

                <form method="POST" action="index.php" class="payment-form">

                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <input type="hidden" name="action" value="process_payment">

                    <div class="form-group">

                        <label for="amount">Payment amount</label>

                        <div class="amount-input">
                            <span>PKR</span>

                            <input type="number" id="amount" name="amount" min="0.01" step="0.01" placeholder="0.00"
                                required>
                        </div>

                    </div>

                    <div class="form-group">

                        <label for="payment_method">Payment method</label>

                        <select id="payment_method" name="payment_method" required>

                            <option value="">Select a payment method</option>

                            <?php foreach ($availableMethods as $key => $label): ?>

                                <option value="<?= e($key) ?>">
                                    <?= e($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="method-information">

                        <span class="method-icon">✓</span>

                        <div>
                            <strong>Flexible payment processing</strong>
                            <p>
                                Each method uses the same payment contract
                                with its own processing implementation.
                            </p>
                        </div>

                    </div>

                    <button type="submit" class="button button-primary button-full"
                        <?= !empty($_SESSION['payment_in_progress']) ? 'disabled' : '' ?>>
                        Process Payment
                    </button>

                </form>

            </article>

            <aside class="panel overview-panel">

                <div class="panel-heading">

                    <div>
                        <p class="eyebrow">PAYMENT METHODS</p>
                        <h2>Supported methods</h2>
                    </div>

                </div>

                <div class="method-list">

                    <div class="method-item">
                        <span class="method-symbol">C</span>

                        <div>
                            <strong>Cash Payment</strong>
                            <small>Process a cash transaction</small>
                        </div>

                        <span class="method-status">Active</span>
                    </div>

                    <div class="method-item">
                        <span class="method-symbol">CC</span>

                        <div>
                            <strong>Credit Card</strong>
                            <small>Simulated card processing</small>
                        </div>

                        <span class="method-status">Active</span>
                    </div>

                    <div class="method-item">
                        <span class="method-symbol">BT</span>

                        <div>
                            <strong>Bank Transfer</strong>
                            <small>Simulated bank transaction</small>
                        </div>

                        <span class="method-status">Active</span>
                    </div>

                </div>

                <div class="overview-note">
                    <strong>One payment service</strong>
                    <p>
                        The application processes every method through
                        the same interface and service.
                    </p>
                </div>

            </aside>

        </section>

        <section class="panel history-panel">

            <div class="panel-heading">

                <div>
                    <p class="eyebrow">RECENT ACTIVITY</p>
                    <h2>Payment history</h2>
                </div>

                <span class="history-count">
                    <?= e(count($paymentHistory)) ?> transactions
                </span>

            </div>

            <?php if ($paymentHistory === []): ?>

                <div class="empty-state">
                    <div class="empty-icon">↗</div>

                    <h3>No transactions yet</h3>

                    <p>
                        Successfully processed payments will appear here.
                    </p>
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>Reference</th>
                                <th>Payment method</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($paymentHistory as $payment): ?>

                                <tr>
                                    <td class="reference-cell">
                                        <?= e($payment['reference'] ?? '') ?>
                                    </td>

                                    <td>
                                        <?= e($payment['payment_method'] ?? '') ?>
                                    </td>

                                    <td class="amount-cell">
                                        PKR
                                        <?= e(
                                            number_format(
                                                (float) ($payment['amount'] ?? 0),
                                                2
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status-badge">
                                            <?= e($payment['status'] ?? '') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= e($payment['processed_at'] ?? '') ?>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

    </main>

    <footer class="footer">

        <p>PayFlow <span>·</span> PHP Payment Processing</p>

    </footer>

</body>

</html>