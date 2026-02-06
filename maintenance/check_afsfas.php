<?php
require_once 'config/db.php';

// 1. Get Douar ID for Afsfas
$stmt = $pdo->prepare("SELECT id, name_ar FROM douars WHERE name_ar LIKE '%افسفاس%'");
$stmt->execute();
$douar = $stmt->fetch();

if (!$douar) {
    die("Error: Douar 'Afsfas' not found.");
}

echo "Checking Douar: " . $douar['name_ar'] . " (ID: " . $douar['id'] . ")\n";
echo "---------------------------------------------------\n";

// 2. Fetch current subscribers
$currentSubs = $pdo->prepare("SELECT id, full_name_ar FROM subscribers WHERE douar_id = ?");
$currentSubs->execute([$douar['id']]);
$dbSubscribers = $currentSubs->fetchAll(PDO::FETCH_ASSOC);

function normalize($str) {
    $str = str_replace(['أ', 'إ', 'آ'], 'ا', $str);
    $str = str_replace('ة', 'ه', $str);
    $str = str_replace('ى', 'ي', $str);
    $str = str_replace(['ک', 'ك'], 'ك', $str);
    $str = preg_replace('/\s+/', ' ', $str);
    return trim($str);
}

// 3. User Provided List (56 entries)
$userList = [
    "العواد لحسن بن لحسين", "العواد براهيم بن لحسين", "العواد علي بن براهيم", "العواد الحسين بن براهيم", "العواد محمد بن الحسين", 
    "العواد حماد بن براهيم", "خلوق حفيظ", "خلوق الحسن", "اخراز لحسن بن علي", "المباركي اسماعيل", 
    "ايت عمر الزهرة", "خلوق حميد", "المباركي بلعيد", "اليوسفي براهيم", "اليوسفي عبد الرحمان", 
    "ابازي حسن", "المباركي الحبيب", "اخراز محمد بن لحسين", "اخراز حسن ابط", "اخراز محمد بن حسن", 
    "بودرقا عمر", "الحسين اخراز 1", "الحسين اخراز 2", "اخراز علي بن مالك", "اخراز عبد الله بن مالك", 
    "اخراز لحسن بن علي", "اخراز عمر بن لحسن", "اخراز بوجمعة", "خلوق علي", "مسجد افسفاس", 
    "اخراز المختار", "اخراز لحسن بن المختار", "اليوسفي عبد الله 1", "اليوسفي عبد الله 2", "اليوسفي لحسن بن حماد", 
    "اليوسفي محمد بن براهيم", "باكير سعيد", "البوسفي الحسين", "اليوسفي محمد بن لحسن", "اليوسفي سعيد", 
    "العواد سعيد", "العواد عمر", "اخراز عمر بلا 1", "اخراز عمر بلا 2", "اخراز بحسين", 
    "اخراز سعيد بلا", "اخراز مصطفى", "اخراز الحسين", "اخراز حسن بن مالك", "اخراز سعيد هوارة", 
    "اخراز عبد الله بن براهيم", "مدرسة افسفاس", "ابازي ابراهيم", "ابازي الحسين", "ابازي عبد الكريم", "ابازي الحسين"
];

$foundIds = [];
$missing = [];
$foundList = [];

foreach ($userList as $targetName) {
    $isFound = false;
    $bestMatch = "";
    $normTarget = normalize($targetName);

    foreach ($dbSubscribers as $dbSub) {
        $normDb = normalize($dbSub['full_name_ar']);
        
        // Exact match check first, then partial if index of same name exists
        if ($normDb === $normTarget) {
            // Found exact. If this ID was already found, we might have multiple subscribers with same name.
            if (!in_array($dbSub['id'], $foundIds)) {
                $isFound = true;
                $bestMatch = $dbSub['full_name_ar'];
                $foundIds[] = $dbSub['id'];
                break;
            }
        }
    }
    
    // If not found exact, try fuzzy/containment
    if (!$isFound) {
        foreach ($dbSubscribers as $dbSub) {
            if (in_array($dbSub['id'], $foundIds)) continue;
            $normDb = normalize($dbSub['full_name_ar']);
            if (mb_strpos($normDb, $normTarget) !== false || mb_strpos($normTarget, $normDb) !== false) {
                $isFound = true;
                $bestMatch = $dbSub['full_name_ar'];
                $foundIds[] = $dbSub['id'];
                break;
            }
        }
    }

    if ($isFound) {
        $foundList[] = "✅ '$targetName' -> '$bestMatch'";
    } else {
        $missing[] = "❌ '$targetName' NOT FOUND";
    }
}

$extras = [];
foreach ($dbSubscribers as $dbSub) {
    if (!in_array($dbSub['id'], $foundIds)) {
        $extras[] = $dbSub['full_name_ar'];
    }
}

echo "--- ANALYSIS REPORT ---\n";
echo "Total in User List: " . count($userList) . "\n";
echo "Total in Database: " . count($dbSubscribers) . "\n\n";

echo "--- MISSING ---\n";
if (empty($missing)) echo "None.\n"; else foreach ($missing as $m) echo $m . "\n";

echo "\n--- EXTRAS IN DB ---\n";
if (empty($extras)) echo "None.\n"; else foreach ($extras as $e) echo "❓ Extra: $e\n";
?>
