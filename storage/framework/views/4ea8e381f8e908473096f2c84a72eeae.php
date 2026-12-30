DUNA DESIGN

<?php echo e($title); ?>


<?php echo e($greeting); ?>


<?php echo e($emailBody); ?>


<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dashboardUrl): ?>
    <?php echo e($button); ?>:
    <?php echo e($dashboardUrl); ?>

<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<?php echo e($footer); ?>

<?php /**PATH /Applications/XAMPP/xamppfiles/htdocs/architecture-back/resources/views/emails/duna/notification-text.blade.php ENDPATH**/ ?>