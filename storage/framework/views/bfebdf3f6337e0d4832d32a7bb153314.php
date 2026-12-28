<?php
    $fa = $lang === 'fa';

    $invoiceDate = static function ($date) use ($fa): string {

        if (!$date) {
            return '-';
        }

        if (!$fa) {
            return $date->format('Y/m/d H:i');
        }

        $formatted = \Morilog\Jalali\Jalalian::fromCarbon(
            $date->toMutable()
        )->format('Y/m/d H:i');

        return strtr($formatted, [
            '0' => '۰',
            '1' => '۱',
            '2' => '۲',
            '3' => '۳',
            '4' => '۴',
            '5' => '۵',
            '6' => '۶',
            '7' => '۷',
            '8' => '۸',
            '9' => '۹',
        ]);
    };

    $t = [
        'invoice' => $fa ? 'رسید خرید اشتراک' : 'Subscription Invoice',
        'number' => $fa ? 'شماره فاکتور' : 'Invoice number',
        'customer' => $fa ? 'نام مشتری' : 'Customer',
        'date' => $fa ? 'تاریخ صدور (شمسی)' : 'Issue date',
        'plan' => $fa ? 'پلن اشتراک' : 'Subscription plan',
        'duration' => $fa ? 'مدت اشتراک' : 'Duration',
        'days' => $fa ? 'روز' : 'days',

        'analysis' => $fa ? 'تحلیل هوش مصنوعی' : 'AI Analysis',
        'image' => $fa ? 'تصویر طراحی' : 'Design Images',
        'panorama' => $fa ? 'پانوراما ۳۶۰' : '360° Panorama',

        'total' => $fa ? 'مبلغ پرداخت‌شده' : 'Total paid',
        'toman' => $fa ? 'تومان' : 'Toman',

        'reference' => $fa ? 'شماره پیگیری پرداخت' : 'Payment reference',
        'gateway' => $fa ? 'درگاه پرداخت' : 'Payment gateway',

        'starts' => $fa ? 'شروع اشتراک (شمسی)' : 'Subscription starts',
        'expires' => $fa ? 'پایان اشتراک (شمسی)' : 'Subscription expires',

        'test' => $fa
            ? 'رسید آزمایشی؛ بدون پرداخت واقعی'
            : 'Sandbox receipt — no real payment',

        'note' => $fa
            ? 'این سند رسید داخلی خرید اشتراک است.'
            : 'This document is an internal subscription receipt.',
    ];
?>

    <!DOCTYPE html>
<html lang="<?php echo e($lang); ?>" dir="<?php echo e($fa ? 'rtl' : 'ltr'); ?>">

<head>

    <meta charset="UTF-8">

    <style>

        body {
            font-family: dejavusans;
            font-size: 10pt;
            color: #362706;
            line-height: 1.8;
        }

        .brand {
            font-size: 29pt;
            font-weight: bold;
        }

        .muted {
            color: #756e63;
            font-size: 9pt;
        }

        .rule {
            border-bottom: 2px solid #c4a67c;
            margin: 14px 0 22px;
        }

        .heading {
            font-size: 19pt;
            font-weight: bold;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f6f3eb;
            padding: 12px;
            text-align: center;
            color: #362706;
        }

        td {
            padding: 10px;
            border-bottom: 1px solid #e4dfd5;
        }

        .quota td {
            text-align: center;
        }

        .total td {
            background: #362706;
            color: #ffffff;
            padding: 16px;
            font-weight: bold;
            font-size: 15pt;
        }

        .test {
            background: #fff3cd;
            padding: 10px;
            text-align: center;
            color: #795b14;
        }

    </style>

</head>

<body>

<!-- BRAND -->

<div class="brand" dir="ltr">
    DUNA DESIGN
</div>

<div class="muted" dir="ltr">
    Architecture &amp; Interior Design
</div>

<div class="rule"></div>

<!-- INVOICE TITLE -->

<div class="heading">
    <?php echo e($t['invoice']); ?>

</div>

<!-- SANDBOX NOTICE -->

<?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if BLOCK]><![endif]--><?php endif; ?><?php if($invoice->isSandbox()): ?>

    <div class="test">
        <?php echo e($t['test']); ?>

    </div>

<?php endif; ?><?php if(\Livewire\Mechanisms\ExtendBlade\ExtendBlade::isRenderingLivewireComponent()): ?><!--[if ENDBLOCK]><![endif]--><?php endif; ?>

<!-- INVOICE INFORMATION -->

<table>

    <tr>
        <td><?php echo e($t['number']); ?></td>

        <td dir="ltr">
            <?php echo e($invoice->invoice_number); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['customer']); ?></td>

        <td>
            <?php echo e($invoice->client_name); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['date']); ?></td>

        <td dir="ltr">
            <?php echo e($invoiceDate($invoice->issued_at)); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['plan']); ?></td>

        <td>
            <?php echo e($invoice->getLocalizedTitle($lang)); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['duration']); ?></td>

        <td>
            <?php echo e($invoice->duration_days); ?>

            <?php echo e($t['days']); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['starts']); ?></td>

        <td dir="ltr">
            <?php echo e($invoiceDate($invoice->subscription_starts_at)); ?>

        </td>
    </tr>

    <tr>
        <td><?php echo e($t['expires']); ?></td>

        <td dir="ltr">
            <?php echo e($invoiceDate($invoice->subscription_expires_at)); ?>

        </td>
    </tr>

</table>

<br>

<!-- SUBSCRIPTION QUOTAS -->

<table class="quota">

    <tr>
        <th><?php echo e($t['analysis']); ?></th>
        <th><?php echo e($t['image']); ?></th>
        <th><?php echo e($t['panorama']); ?></th>
    </tr>

    <tr>
        <td><?php echo e($invoice->analysis_limit); ?></td>
        <td><?php echo e($invoice->image_limit); ?></td>
        <td><?php echo e($invoice->panorama_limit); ?></td>
    </tr>

</table>

<br>

<!-- TOTAL PAYMENT -->

<table class="total">

    <tr>

        <td>
            <?php echo e($t['total']); ?>

        </td>

        <td>
            <?php echo e(number_format($invoice->amountInToman())); ?>

            <?php echo e($t['toman']); ?>

        </td>

    </tr>

</table>

<br>

<!-- PAYMENT INFORMATION -->

<table>

    <tr>

        <td><?php echo e($t['gateway']); ?></td>

        <td>
            <?php echo e($invoice->payment_gateway); ?>

        </td>

    </tr>

    <tr>

        <td><?php echo e($t['reference']); ?></td>

        <td dir="ltr">
            <?php echo e($invoice->payment_ref_id); ?>

        </td>

    </tr>

</table>

<br>

<!-- FOOTER -->

<div class="muted">
    <?php echo e($t['note']); ?>

</div>

</body>

</html>
<?php /**PATH /Applications/XAMPP/xamppfiles/htdocs/architecture-back/resources/views/pdf/subscription-invoice.blade.php ENDPATH**/ ?>