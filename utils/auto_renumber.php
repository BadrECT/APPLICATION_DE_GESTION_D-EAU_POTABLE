<?php
// utils/auto_renumber.php

function reorderSubscribers($pdo) {
    // Order of Douars map (Based on user request)
    $douarMap = [
        'تزنيرين' => 1,
        'تزنرين' => 1,
        'ترزاط' => 2,
        'تفركي' => 3,
        'افسفاس' => 4,
        'أديا' => 5,
        'الديا' => 5,
        'توريرت' => 6,
        'تاوريرت' => 6,
        'اغزرا' => 6
    ];

    try {
        // We might already be in a transaction if the caller started one. 
        $inTransaction = $pdo->inTransaction();
        if (!$inTransaction) {
            $pdo->beginTransaction();
        }

        // Get all subs
        $sql = "SELECT s.id, s.full_name_ar, d.name_ar as douar_name 
                FROM subscribers s 
                LEFT JOIN douars d ON s.douar_id = d.id";
        $subscribers = $pdo->query($sql)->fetchAll();

        // Helper to find order
        $getDouarRank = function($name, $map) {
            if (!$name) return 99;
            foreach ($map as $key => $rank) {
                if (mb_strpos($name, $key) !== false) {
                    return $rank;
                }
            }
            return 99;
        };

        // Sort: 1. Douar Rank, 2. Name Alphabetical
        usort($subscribers, function($a, $b) use ($douarMap, $getDouarRank) {
            $rankA = $getDouarRank($a['douar_name'], $douarMap);
            $rankB = $getDouarRank($b['douar_name'], $douarMap);

            if ($rankA === $rankB) {
                return strcmp($a['full_name_ar'], $b['full_name_ar']);
            }
            return $rankA - $rankB;
        });

        // Step 1: Set to temporary negative IDs to free up the positive range 1..N
        foreach ($subscribers as $sub) {
            $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?")
                ->execute(["TEMP_" . $sub['id'], $sub['id']]);
        }

        // Step 2: Assign sequential numbers 1..N
        $counter = 1;
        foreach ($subscribers as $sub) {
            $pdo->prepare("UPDATE subscribers SET subscription_number = ? WHERE id = ?")
                ->execute([$counter, $sub['id']]);
            $counter++;
        }

        if (!$inTransaction) {
            $pdo->commit();
        }
        return true;

    } catch (Exception $e) {
        if (!$inTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // Log error or handle it? For now just return false
        return false;
    }
}
?>
