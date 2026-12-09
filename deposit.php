<?php
declare(strict_types=1);
$u = require_login();
$pdo = db();
ensure_schema();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $amountRaw = trim((string)($_POST['amount'] ?? ''));
    $method = (string)($_POST['method'] ?? '');
    $utr = strtoupper(preg_replace('/\\s+/', '', (string)($_POST['utr_number'] ?? '')));

    if (!is_numeric($amountRaw) || (float)$amountRaw < 1000 || (float)$amountRaw > 10000000) {
        $errors[] = 'Enter an amount between ₹1,000 and ₹1,00,00,000.';
    }
    if (!in_array($method, ['bank_transfer', 'upi'], true)) {
        $errors[] = 'Choose a valid payment method.';
    }
    if (!preg_match('/^[A-Z0-9-]{6,40}$/', $utr)) {
        $errors[] = 'Enter the UTR / transaction reference (6–40 letters or numbers).';
    }

    if (!$errors) {
        try {
            $check = $pdo->prepare("SELECT id FROM deposits WHERE utr_number=? AND status IN ('pending','processing','completed') LIMIT 1");
            $check->execute([$utr]);
            if ($check->fetchColumn()) {
                $errors[] = 'This UTR has already been submitted. Check your deposit history.';
            } else {
                $depositId = 'VG-DEP-' . strtoupper(bin2hex(random_bytes(4)));
                $q = $pdo->prepare("INSERT INTO deposits (deposit_id,user_id,amount,method,bank_ref_number,utr_number,status,wallet_credited,created_at,updated_at) VALUES (?,?,?,?,?,?,'pending',0,NOW(),NOW())");
                $q->execute([$depositId, $u['id'], number_format((float)$amountRaw, 2, '.', ''), $method, $utr, $utr]);
                flash('Deposit request submitted. Your wallet will be credited only after an administrator verifies the payment.', 'success');
                redirect(back_url('/dashboard/deposit'));
            }
        } catch (Throwable $e) {
            error_log('Vanguard deposit request failed: ' . $e->getMessage());
            $errors[] = 'Could not submit the deposit request. Please check the database setup or contact support.';
        }
    }
}

if($errors&&isset($_POST['back'])){flash($errors[0],'error');redirect(back_url('/dashboard/deposit'));}
$q = $pdo->prepare("SELECT deposit_id,amount,method,utr_number,status,admin_note,created_at,verified_at FROM deposits WHERE user_id=? ORDER BY id DESC LIMIT 100");
$q->execute([$u['id']]);
$rows = $q->fetchAll();

page_start('Add funds');
?>
<div class="card">
 <div class="dash-eyebrow">WALLET FUNDING</div>
 <h1>Add funds</h1>
 <p>Submit your payment details below. A deposit request does not add money immediately; the wallet is credited after payment verification.</p>
 <?php foreach ($errors as $error): ?><div class="alert error"><?=e($error)?></div><?php endforeach; ?>
 <div class="alert warning"><strong>Before submitting:</strong> Transfer money only to payment details officially provided by Vanguard. This page does not display or verify a bank account or UPI ID. Never send money to a personal account shared by an unverified person.</div>
 <form method="post" class="deposit-form">
  <?=csrf_field()?>
  <div class="field"><label for="deposit-amount">Amount (₹)</label><input id="deposit-amount" name="amount" type="number" min="1000" max="10000000" step="0.01" placeholder="Enter amount" required value="<?=e($_POST['amount']??'')?>"><small>Minimum deposit: ₹1,000</small></div>
  <div class="field"><label for="deposit-method">Payment method</label><select id="deposit-method" name="method" required><option value="">Select payment method</option><option value="upi" <?=($_POST['method']??'')==='upi'?'selected':''?>>UPI</option><option value="bank_transfer" <?=($_POST['method']??'')==='bank_transfer'?'selected':''?>>Bank transfer (IMPS / NEFT / RTGS)</option></select></div>
  <div class="field"><label for="deposit-utr">UTR / Transaction reference</label><input id="deposit-utr" name="utr_number" type="text" minlength="6" maxlength="40" autocomplete="off" placeholder="Enter payment UTR / reference number" required value="<?=e($_POST['utr_number']??'')?>"><small>Use the reference number shown by your bank or UPI app after a successful transfer.</small></div>
  <button class="btn primary" type="submit">Submit deposit request</button>
 </form>
</div>
<div class="card">
 <h2>Deposit history</h2>
 <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Amount</th><th>Method</th><th>UTR</th><th>Status</th><th>Date</th><th>Admin note</th></tr></thead><tbody>
 <?php foreach ($rows as $r): ?><tr><td><?=e($r['deposit_id'])?></td><td>₹<?=number_format((float)$r['amount'],2)?></td><td><?=e(strtoupper(str_replace('_',' ',$r['method'])))?></td><td><?=e($r['utr_number']??'—')?></td><td><span class="status-pill status-<?=e($r['status'])?>"><?=e(ucfirst($r['status']))?></span></td><td><?=e($r['created_at'])?></td><td><?=e($r['admin_note']??'—')?></td></tr><?php endforeach; ?>
 <?php if (!$rows): ?><tr><td colspan="7">No deposit requests yet.</td></tr><?php endif; ?>
 </tbody></table></div>
</div>
<?php page_end(); ?>
