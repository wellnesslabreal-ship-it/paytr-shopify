<?php
// PayTR → Shopify Callback

// 1️⃣ POST verisini al
$raw_post = file_get_contents('php://input');
$data = json_decode($raw_post, true);

// Loglamak isteğe bağlı (Vercel dosya sistemi geçici, test amaçlı)
file_put_contents('/tmp/paytr_log.txt', date('Y-m-d H:i:s') . " - " . $raw_post . "\n", FILE_APPEND);

// 2️⃣ Güvenlik: hash kontrolü (PayTR docs'dan al) - örnek
$merchant_salt = "GW8ptc2MJ1KaR7ze";
$hash = base64_encode(sha1($data['merchant_oid'].$data['status'].$data['total_amount'].$merchant_salt, true));

if($hash !== $data['hash']){
    http_response_code(400);
    echo "INVALID HASH";
    exit;
}

// 3️⃣ Ödeme başarılı mı kontrol et
if($data['status'] == 'success') {

    // Shopify API bilgileri
    $shopify_domain = "https://www-wellnesslab.myshopify.com/";
    $access_token = "f93bfb1a2ab8a17525c68e17c6e41f69";

    // Sipariş numarası (PayTR merchant_oid)
    $order_id = $data['merchant_oid'];

    // Shopify'a POST (ödeme onayı)
    $ch = curl_init("https://$shopify_domain/admin/api/2024-07/orders/$order_id/transactions.json");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "X-Shopify-Access-Token: $access_token"
    ]);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
        "transaction" => [
            "kind" => "sale",
            "status" => "success",
            "amount" => $data['total_amount']/100  // PayTR kuru varsa düzelt
        ]
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $response = curl_exec($ch);
    curl_close($ch);

}

// 4⃣ PayTR’e mutlaka OK dön
echo "OK";
?>
