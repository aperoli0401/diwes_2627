<?php if (isset($notify)): ?>
    <div class="alert theme-success alert-dismissible fade show" role="alert">
        <strong>MENSAJE: </strong> <?= $notify; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>
