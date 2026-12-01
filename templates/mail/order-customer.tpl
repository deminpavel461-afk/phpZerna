<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= escape($title) ?></title>
</head>
<body style="margin:0;padding:0;background-color:#f6f0e3;color:#242620;font-family:Manrope,'Segoe UI',Arial,sans-serif;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#f6f0e3" style="width:100%;background-color:#f6f0e3;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <!--[if mso]><table role="presentation" width="600" align="center"><tr><td><![endif]-->
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#fff9ee"
                    style="width:100%;max-width:600px;background-color:#fff9ee;border:1px solid #d8d8c7;border-radius:20px;border-spacing:0;">
                    <tr>
                        <td bgcolor="#c4cfbe" style="padding:24px 24px 28px;background-color:#c4cfbe;border-top:5px solid #a94722;border-radius:19px 19px 0 0;">
                            <p style="margin:0 0 20px;color:#2e5040;font-family:Nunito,'Segoe UI',Arial,sans-serif;font-size:25px;font-weight:900;line-height:1.2;">
                                Зёрна <span style="font-size:13px;font-weight:600;">· кофейня</span>
                            </p>
                            <h1 style="margin:0 0 10px;color:#242620;font-family:Nunito,'Segoe UI',Arial,sans-serif;font-size:34px;font-weight:900;line-height:1.12;">
                                <?= escape($title) ?>
                            </h1>
                            <p style="margin:0;color:#242620;font-size:16px;line-height:1.55;"><?= escape($nextStep) ?></p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:23px 24px 26px;">
                            <h2 id="order-items" style="margin:0 0 8px;color:#2e5040;font-family:Nunito,'Segoe UI',Arial,sans-serif;font-size:21px;font-weight:800;line-height:1.3;">
                                Состав заказа
                            </h2>
                            <table aria-labelledby="order-items" width="100%" cellpadding="0" cellspacing="0"
                                style="width:100%;border-collapse:collapse;font-size:15px;line-height:1.4;">
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <th scope="row" align="left" valign="top" style="padding:12px 8px 12px 0;border-bottom:1px solid #d8d8c7;color:#242620;font-weight:700;overflow-wrap:anywhere;">
                                            <?= escape($item['name']) ?>
                                            <br><span style="color:#494e44;font-size:13px;font-weight:400;"><?= escape($item['details']) ?></span>
                                        </th>
                                        <td align="right" valign="top" style="padding:12px 0;border-bottom:1px solid #d8d8c7;color:#242620;white-space:nowrap;">
                                            <?= escape($item['amount']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                            <table aria-label="Стоимость заказа" width="100%" cellpadding="0" cellspacing="0" bgcolor="#e6ebdf"
                                style="width:100%;margin-top:22px;background-color:#e6ebdf;border-radius:14px;border-spacing:0;font-size:15px;line-height:1.4;">
                                <tr>
                                    <th scope="row" align="left" style="padding:14px 14px 3px;color:#494e44;font-weight:400;">Позиции</th>
                                    <td align="right" style="padding:14px 14px 3px 0;color:#242620;white-space:nowrap;"><?= escape($subtotal) ?></td>
                                </tr>
                                <?php if ($delivery !== null): ?>
                                    <tr>
                                        <th scope="row" align="left" style="padding:3px 14px;color:#494e44;font-weight:400;">Доставка</th>
                                        <td align="right" style="padding:3px 14px 3px 0;color:#242620;white-space:nowrap;"><?= escape($delivery) ?></td>
                                    </tr>
                                <?php endif; ?>
                                <tr>
                                    <th scope="row" align="left" style="padding:10px 14px 14px;color:#2e5040;font-size:20px;font-weight:800;">Итого</th>
                                    <td align="right" style="padding:10px 14px 14px 0;color:#2e5040;font-size:20px;font-weight:800;white-space:nowrap;">
                                        <?= escape($total) ?>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
                <!--[if mso]></td></tr></table><![endif]-->
            </td>
        </tr>
    </table>
</body>
</html>
