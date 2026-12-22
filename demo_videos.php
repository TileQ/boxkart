<?php
/** Boxkart · Settings · Demo videos: the video behind "Watch demo" for each client module. Without a link the built-in walkthrough plays. Super admin only, as in the HTML. */
require __DIR__ . '/includes/init.php';

if ($USER['role'] !== 'super_admin') {
    flash('err', 'Demo videos are set by the super admin.');
    redirect('dashboard.php');
}
$mods = demo_modules();
/** A link the client screen can play inside the page: YouTube, Vimeo or a video file. */
$plays = function ($v) {
    return (bool) preg_match('~^https://(www\.)?(youtube\.com/(watch\?v=|embed/|shorts/)|youtu\.be/|vimeo\.com/\d|player\.vimeo\.com/video/\d)~i', $v) || (bool) preg_match('~^https://\S+\.(mp4|webm)(\?\S*)?$~i', $v);
};
if (is_post()) {
    $new = array();
    foreach ($mods as $k => $t) {
        $v = mb_substr(trim(post('v_' . $k)), 0, 300);
        if ($v !== '' && !preg_match('~^https://\S+$~i', $v)) {
            flash('err', 'The link for ' . $t . ' must start with https://');
            redirect('demo_videos.php');
        }
        $new[$k] = $v;
    }
    foreach ($new as $k => $v) {
        save_setting('demo_' . $k, $v);
    }
    log_activity('Changed demo videos', implode(', ', array_keys(array_filter($new, 'strlen'))) ?: 'none');
    flash('ok', 'Saved. Watch demo now plays these.');
    redirect('demo_videos.php');
}
$links = demo_links();
$page = array('title' => 'Demo videos', 'crumb' => 'Settings', 'active' => 'howto');
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <?= panel_head('Demo videos', 'The video behind Watch demo for each client module. Without a link the built-in walkthrough plays.') ?>
  <p class="note" style="max-width:none">Paste a YouTube, Vimeo or .mp4 link for a module. Until a link is added, Watch demo plays the built-in animated walkthrough.</p>
  <form method="post"><?= csrf_field() ?>
    <div class="tblwrap"><table><thead><tr><th>Module</th><th style="width:55%">Video link</th><th>Now plays</th><th></th></tr></thead><tbody>
<?php foreach ($mods as $k => $t): $v = isset($links[$k]) ? $links[$k] : ''; ?>
      <tr><td><b><?= e($t) ?></b></td><td><input type="url" name="v_<?= e($k) ?>" value="<?= e($v) ?>" maxlength="300" placeholder="https://youtu.be/…" aria-label="Video link for <?= e($t) ?>" style="width:100%"></td>
        <td><?= $v === '' ? pill('Walkthrough', 'grey') : ($plays($v) ? pill('Your video', 'green') : pill('Link only', 'amber')) ?></td><td><?= $v !== '' ? '<a class="mini" href="' . e($v) . '" target="_blank" rel="noopener">Preview</a>' : '<span class="sub">built-in</span>' ?></td></tr>
<?php endforeach; ?>
    </tbody></table></div>
    <div class="tools" style="margin-top:14px"><button class="btn" type="submit">Save the links</button></div>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php';
