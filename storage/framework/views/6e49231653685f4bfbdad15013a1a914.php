<!DOCTYPE html>
<html lang="<?php echo e($locale); ?>" dir="<?php echo e($direction); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">
    <title><?php echo e($title); ?></title>
</head>

<body style="
    margin:0;
    padding:0;
    background:#F6F3EB;
    font-family:Tahoma,Arial,sans-serif;
    color:#362706;
">

<table width="100%" cellpadding="0" cellspacing="0"
       role="presentation"
       style="background:#F6F3EB;">

    <tr>
        <td align="center" style="padding:32px 16px;">

            <table width="100%" cellpadding="0"
                   cellspacing="0" role="presentation"
                   style="max-width:600px;">

                <tr>
                    <td align="center" dir="ltr" style="
                        padding:36px 20px;
                        background:#362706;
                        border-radius:12px 12px 0 0;
                    ">

                        <div style="
                            color:#FFFDF8;
                            font-size:30px;
                            font-weight:bold;
                            letter-spacing:2px;
                        ">
                            DUNA DESIGN
                        </div>

                        <div style="
                            margin-top:10px;
                            font-size:10px;
                            letter-spacing:1px;
                            color:#C4A67C;
                        ">
                            ARCHITECTURE & INTERIOR DESIGN
                        </div>

                    </td>
                </tr>

                <tr>
                    <td dir="<?php echo e($direction); ?>" style="
                        background:#FFFDF8;
                        padding:32px;
                        border:1px solid #E6DFD1;
                        border-top:0;
                        border-radius:0 0 12px 12px;
                    ">

                        <h1 style="
                            margin:0 0 24px;
                            color:#362706;
                            font-size:26px;
                            line-height:1.6;
                        ">
                            <?php echo e($title); ?>

                        </h1>

                        <p style="
                            font-size:16px;
                            font-weight:bold;
                        ">
                            <?php echo e($greeting); ?>

                        </p>

                        <p style="
                            font-size:15px;
                            line-height:2;
                            color:#645B4D;
                        ">
                            <?php echo e($emailBody); ?>

                        </p>

                        <?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($dashboardUrl): ?>
                            <table width="100%"
                                   role="presentation"
                                   style="margin-top:30px;">

                                <tr>
                                    <td align="center">

                                        <a href="<?php echo e($dashboardUrl); ?>"
                                           style="
                                            display:inline-block;
                                            padding:14px 28px;
                                            border-radius:6px;
                                            background:#8C7048;
                                            color:#FFFFFF;
                                            font-size:14px;
                                            text-decoration:none;
                                        ">
                                            <?php echo e($button); ?>

                                        </a>

                                    </td>
                                </tr>

                            </table>
                        <?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

                        <p style="
                            margin-top:32px;
                            padding-top:20px;
                            border-top:1px solid #E6DFD1;
                            font-size:11px;
                            line-height:1.8;
                            color:#827663;
                            text-align:center;
                        ">
                            <?php echo e($footer); ?>

                        </p>

                    </td>
                </tr>

                <tr>
                    <td align="center" dir="ltr" style="
                        padding:22px;
                        color:#827663;
                        font-size:11px;
                    ">
                        DUNA DESIGN © <?php echo e(date('Y')); ?>

                    </td>
                </tr>

            </table>

        </td>
    </tr>

</table>

</body>
</html>
<?php /**PATH /Applications/XAMPP/xamppfiles/htdocs/architecture-back/resources/views/emails/duna/notification.blade.php ENDPATH**/ ?>