<?php
require_once 'config/db.php';

function normalize($str) {
    $str = str_replace(['أ', 'إ', 'آ'], 'ا', $str);
    $str = str_replace('ة', 'ه', $str);
    $str = str_replace('ى', 'ي', $str);
    // Replace different Kaf/Hamza issues if any
    $str = str_replace(['ک', 'ك'], 'ك', $str);
    $str = preg_replace('/\s+/', ' ', $str);
    return trim($str);
}

function verifyDouar($pdo, $douarNames, $userList) {
    // Find Douar ID
    $placeholders = implode(',', array_fill(0, count($douarNames), '?'));
    $stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE ? OR name_ar LIKE ?");
    // Simplified for this check
    $douar = null;
    foreach($douarNames as $name) {
        $st = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE ?");
        $st->execute(["%$name%"]);
        $res = $st->fetch();
        if ($res) { $douar = $res; break; }
    }

    if (!$douar) return "Douar " . implode('/', $douarNames) . " non trouvé.\n";

    $stmt = $pdo->prepare("SELECT id, full_name_ar FROM subscribers WHERE douar_id = ?");
    $stmt->execute([$douar['id']]);
    $dbSubs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $missing = [];
    $foundIds = [];

    foreach ($userList as $target) {
        $normTarget = normalize($target);
        $found = false;
        foreach ($dbSubs as $dbSub) {
            $normDb = normalize($dbSub['full_name_ar']);
            if ($normDb === $normTarget) {
                $foundIds[] = $dbSub['id'];
                $found = true;
                break;
            }
        }
        if (!$found) $missing[] = $target;
    }

    $report = "### Douar: " . $douar['name_ar'] . " (ID: " . $douar['id'] . ")\n";
    $report .= "- Prévus: " . count($userList) . "\n";
    $report .= "- Trouvés en DB: " . (count($userList) - count($missing)) . "\n";
    
    if (empty($missing)) {
        $report .= "✅ **Tous les noms sont corrects et présents.**\n";
    } else {
        $report .= "❌ **Noms manquants ou mal orthographiés :**\n";
        foreach ($missing as $m) $report .= "  - $m\n";
    }
    
    return $report . "\n";
}

$tourirtList = [
    "بلبوري حادة", "عمر ايت بهي ايت مبارك", "ايت مبارك علي", "مسجد اغزراء", "اكيرار علي بوعلي",
    "العلالي محمد بن لحسن", "العالي محمد", "مسجد ايت لشگر", "بويردن الحسين", "المباركي الحاج سعيد",
    "المباركي محمد الحسن", "العلالي عبد الله", "اكيرار بهي", "اكيرار العربي 1", "اكيرار العربي 2",
    "اكيرار مصطفى", "العالي العربي", "اكيرار الحسين", "اكيرار الحسن بن براهيم", "اكيرار الحسن بن محمد",
    "جبيرو محمد", "بلبوري بوجمعة", "بوالنيت ادريس", "انقام المختار", "ايت توريوت علي", "انقام الحسين",
    "بوالنيت مصطفى 1", "بوالنيت مصطفى 2", "احمد بوالنيت الشيخ", "اكيرار الحسن بن محمد", "بوالنيت الحسين",
    "بوالنيت اسماعيل", "بوالنيت عبد الله", "بوالنيت رشيد", "بوالنيت عبد السلام", "بوالنيت الحسن",
    "بلبوري الحسين 1", "بلبوري الحسين 2", "بلبوري حماد", "بلبوري بحسين", "بوالنيت عبد الرحيم",
    "هنين علي", "مسجد الجمعية", "مقر الجمعية"
];

$teznirinList = [
    "ايت مبارك ابراهيم 1", "ايت مبارك ابراهيم 2", "ايت مبارك ابراهيم 3", "ايت مبارك حسن", "ايت مبارك حسن ايت عمر",
    "المباركي الطيب", "ايت مبارك عبد الرحمان", "ايت مبارك عمر", "ايت مبارك عزيز", "ايت مبارك سعيد",
    "المباركي المختار", "المباركي براهيم 1", "المباركي براهيم 2", "المباركي الحسين بن محمد",
    "المباركي عمر بن حمد", "المباركي حسن بن حمد", "المباركي محمد 1", "المباركي محمد 2", "المباركي سعيد 1",
    "المباركي سعيد 2", "المباركي الحسن", "ايت مبارك بحسين 1", "ايت مبارك بحسين 2", "ايت مبارك علي بن لحسين",
    "ايت مبارك اسماعيل", "اوفقير حسن", "ايت مبارك محمد بن حماد", "المباركي جمال", "المباركي رضوان",
    "ايت مبارك عمر بن علي", "ايت مبارك حمد بن الحاج 1", "ايت مبارك حمد بن الحاج 2", "ايت مبارك سي محمد بن الحاج",
    "ايت مبارك عبد الرحمان", "المباركي ابراهيم لامين", "المباركي عمر الأمين", "المباركي الحسين الأمين",
    "المباركي الحسن بن مالك", "المباركي سعيد بن محمد", "المباركي حسن الامين", "المباركي الحسين الرومي",
    "المباركي العربي بن بوجمعة", "اوفقير براهيم", "اوفقير محمد", "المباركي ادريس بن لامين",
    "المباركي علي بن براهيم", "المباركي براهيم بن حمد", "ايت مبارك عبد الله", "تزمرين بحسين",
    "تزمرين محمد", "تزمرين العربي بن محمد", "اوفقير الحسين", "ايت مبارك لحسن بن لحاج",
    "المباركي عبد الرحمن بن براهيم", "المباركي عمر بن براهيم 1", "المباركي حسن بن براهيم",
    "المباركي رضوان", "المباركي عادل", "مسجد تزنيرين", "مدرسة تزنيرين"
];

echo "## Rapport de Vérification Finale\n\n";
echo verifyDouar($pdo, ['توريرت', 'اغزرا'], $tourirtList);
echo verifyDouar($pdo, ['تزنيرين', 'تزنرين'], $teznirinList);
?>
