<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $letter['request_code'] }} &middot; Official Class Excuse</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Fraunces:wght@700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;background:#f5f2ef;color:#202333;font-family:Inter,sans-serif}.toolbar{position:sticky;top:0;display:flex;justify-content:flex-end;gap:10px;padding:14px 24px;background:rgba(255,255,255,.88);backdrop-filter:blur(16px);border-bottom:1px solid #ece7e3}.toolbar button{border:0;border-radius:12px;padding:10px 16px;font-weight:700;cursor:pointer}.toolbar .print{background:#b11226;color:#fff}.toolbar .close{background:#fff;border:1px solid #ddd7d2}.paper{width:min(820px,calc(100% - 32px));margin:28px auto 56px;background:#fff;border-radius:22px;padding:56px 64px;box-shadow:0 24px 70px rgba(64,36,31,.12)}.brand{display:flex;align-items:center;gap:16px;padding-bottom:22px;border-bottom:3px solid #b11226}.brand img{width:64px;height:64px;border-radius:50%;object-fit:cover}.brand small{display:block;color:#b11226;font-weight:800;letter-spacing:.08em}.brand h1{font:700 25px Fraunces,serif;margin:4px 0}.meta{display:grid;grid-template-columns:repeat(2,1fr);gap:12px;margin:28px 0}.meta div{padding:14px 16px;border:1px solid #eee7e4;border-radius:14px;background:#fbfaf9}.meta span{display:block;color:#7c8495;font-size:11px;text-transform:uppercase;letter-spacing:.08em}.meta b{display:block;margin-top:5px;font-size:13px}.letter-copy{font-size:14px;line-height:1.8}.letter-copy strong{color:#991224}.refs{margin-top:26px;padding:18px;border-radius:16px;background:#faf6f5;border:1px solid #f1dadd}.refs h2{font-size:13px;margin:0 0 10px;color:#991224}.refs p{margin:4px 0;font-size:12px}.signature{margin-top:54px;display:grid;grid-template-columns:1fr 1fr;gap:60px}.signature div{border-top:1px solid #747987;padding-top:8px;text-align:center;font-size:12px}.foot{margin-top:36px;padding-top:18px;border-top:1px solid #eee7e4;color:#7c8495;font-size:11px}@media(max-width:640px){.paper{padding:32px 24px}.meta,.signature{grid-template-columns:1fr}.brand h1{font-size:21px}}@media print{body{background:#fff}.toolbar{display:none}.paper{margin:0;width:100%;box-shadow:none;border-radius:0;padding:36px 48px}}
</style>
<style>
.adviser-review{margin:20px 0;padding:16px;border:1px solid #e8d8dc;border-radius:12px;background:#faf6f7;font-size:14px}.adviser-review p{margin:0 0 10px}.adviser-review textarea{display:block;width:100%;margin:6px 0 10px;padding:8px;border:1px solid #d2c5ca;border-radius:8px;font:inherit}.adviser-review button{margin-right:8px;padding:8px 12px;border:1px solid #9e1028;border-radius:8px;color:#9e1028;background:white;font:inherit;cursor:pointer}.adviser-review button:first-of-type{background:#9e1028;color:#fff}.review-draft{font-weight:700;color:#991224}
</style>
</head>
<body>
<div class="toolbar"><button class="close" onclick="window.close()">Close</button><button class="print" onclick="window.print()">Print / Save PDF</button></div>
<main class="paper">
  @if (!empty($adviserReceipt))
    <section class="adviser-review" aria-label="Letter receipt">
      @if ($letter['acknowledged_at'])
        <p>Receipt acknowledged &middot; {{ $letter['acknowledged_at'] }}</p>
      @else
        <form method="post">@csrf<button type="submit">Acknowledge receipt</button></form>
      @endif
    </section>
  @endif
  <header class="brand"><img src="<?= e(APP_URL) ?>/assets/images/bsulogo.jpg" alt="BatStateU logo"><div><small>BATANGAS STATE UNIVERSITY &middot; ARASOF-NASUGBU</small><h1>Office of Culture and Arts</h1><p>Official Academic Accommodation Notice</p></div></header>
  <section class="meta"><div><span>Reference</span><b><?= e($letter['communication_reference']) ?></b></div><div><span>Request</span><b><?= e($letter['request_code']) ?></b></div><div><span>Student Artist</span><b><?= e($letter['first_name'].' '.$letter['last_name']) ?> &middot; <?= e($letter['id_number']) ?></b></div><div><span>Course / class</span><b><?= e($letter['course']) ?> &middot; <?= e($letter['class_details']) ?></b></div></section>
  <div class="letter-copy">
    <p>To the concerned faculty member:</p>
    <p>This notice confirms that <strong><?= e($letter['first_name'].' '.$letter['last_name']) ?></strong> is listed for the official activity <strong><?= e($letter['title']) ?></strong> on <strong><?= e(format_date($letter['event_date'], 'F j, Y')) ?></strong><?= $letter['event_time'] ? ' at '.e(format_date($letter['event_time'], 'g:i A')) : '' ?><?= $letter['location'] ? ' in '.e($letter['location']) : '' ?>.</p>
    <p>The Student Artist may receive the recorded academic accommodation, subject to faculty coordination and completion of the approved catch-up plan: <strong><?= e($letter['catchup_plan']) ?></strong>.</p>
    <p>This document records an authorized notice; it does not waive academic requirements.</p>
  </div>
  <section class="refs">
    <h2>OCA decision record</h2>
    <p><strong>Workflow status:</strong> {{ $letter['excuse_status'] }}</p>
    @if ($letter['vcaa_reference'])<p><strong>Historical VCAA reference:</strong> {{ $letter['vcaa_reference'] }}</p>@endif
    @if ($letter['chancellor_reference'])<p><strong>Historical Chancellor reference:</strong> {{ $letter['chancellor_reference'] }}</p>@endif
    @if ($letter['dean_transmittal_reference'])<p><strong>Historical college transmittal:</strong> {{ $letter['dean_transmittal_reference'] }}</p>@endif
  </section>
  <section class="signature"><div>Office of Culture and Arts<br><small>Approved by OCA</small></div><div>Receiving College / Faculty<br><small>{{ $letter['acknowledged_at'] ? 'Receipt acknowledged' : 'For acknowledgement' }}</small></div></section>
  <footer class="foot">Validate the reference with the Office of Culture and Arts before acting on a printed copy.</footer>
</main>
</body>
</html>
