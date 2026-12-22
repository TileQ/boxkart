<?php /** Boxkart · bottom of every signed-in page */ ?>
<?php if (!defined('APP_NAME')) {     http_response_code(403);     exit('No direct access.'); } ?>
    </div>
  </div>
  <div class="jw-back" data-menu-close></div>
</div>
<div class="toast" id="toast"></div>
<script src="assets/js/app.js?v=1"></script>
<?php if (!empty($page['js'])): foreach ((array) $page['js'] as $__j): ?>
<script src="<?= e($__j) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
