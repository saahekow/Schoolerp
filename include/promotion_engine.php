<?php

function getLevelPromotionRequirements($conn, $level_id){

    $stmt = $conn->prepare("
        SELECT COUNT(*) as total_subjects,
               SUM(CASE WHEN type = 'core' THEN 1 ELSE 0 END) as core_subjects
        FROM subjects
        WHERE level_id = :level
        AND status = 'active'
    ");

    $stmt->execute([':level' => $level_id]);
    $requirements = $stmt->fetch(PDO::FETCH_ASSOC);

    return [
        'total_subjects' => (int)($requirements['total_subjects'] ?? 0),
        'core_subjects' => (int)($requirements['core_subjects'] ?? 0)
    ];
}

function calculateYearPerformance($conn, $student_id, $academic_year_id){

    // Average each subject across the academic year so promotion decisions
    // are based on yearly subject performance instead of raw result rows.
    $stmt = $conn->prepare("
        SELECT subject_id,
               COALESCE(subjects.type, 'core') as subject_type,
               AVG(COALESCE(results.final_score, results.score, 0)) as subject_average
        FROM results
        JOIN exams ON results.exam_id = exams.id
        JOIN subjects ON results.subject_id = subjects.id
        WHERE results.student_id = :student
        AND exams.academic_year_id = :year
        GROUP BY subject_id, subjects.type
    ");

    $stmt->execute([
        ':student'=>$student_id,
        ':year'=>$academic_year_id
    ]);

    $subjects = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if(empty($subjects)){
        return null;
    }

    $total = 0;
    $failed = 0;
    $coreSubjects = 0;
    $failedCoreSubjects = 0;

    foreach($subjects as $sub){
        $subjectAverage = (float)$sub['subject_average'];
        $isCoreSubject  = strtolower((string)$sub['subject_type']) === 'core';

        $total += $subjectAverage;

        if($subjectAverage < 50){
            $failed++;
        }

        if($isCoreSubject){
            $coreSubjects++;

            if($subjectAverage < 50){
                $failedCoreSubjects++;
            }
        }
    }

    $yearAverage = $total / count($subjects);

    return [
        'average' => round($yearAverage,2),
        'failed_subjects' => $failed,
        'total_subjects' => count($subjects),
        'core_subjects' => $coreSubjects,
        'failed_core_subjects' => $failedCoreSubjects
    ];
}

function evaluatePromotionEligibility($rule, $performance, $requirements = null){

    if(!$rule){
        return [
            'decision' => 'Repeat',
            'reason' => 'No promotion rule configured for this level.'
        ];
    }

    if(!$performance){
        return [
            'decision' => 'Repeat',
            'reason' => 'No results found for this academic year.'
        ];
    }

    if(!$requirements || (int)$requirements['total_subjects'] <= 0){
        return [
            'decision' => 'Repeat',
            'reason' => 'No active subjects configured for this level.'
        ];
    }

    $hasCompleteResults =
        (int)$performance['total_subjects'] >= (int)$requirements['total_subjects'];

    $meetsAverageRule = (float)$performance['average'] >= (float)$rule['min_average'];
    $meetsFailureRule = (int)$performance['failed_subjects'] <= (int)$rule['max_failed_subjects'];

    $requiresCorePass = !empty($rule['require_core_pass']);
    $meetsCoreRule = true;

    if($requiresCorePass){
        $meetsCoreRule =
            (int)$performance['core_subjects'] >= (int)$requirements['core_subjects'] &&
            (int)$performance['failed_core_subjects'] === 0;
    }

    return [
        'decision' => ($hasCompleteResults && $meetsAverageRule && $meetsFailureRule && $meetsCoreRule) ? 'Promote' : 'Repeat',
        'reason' => buildPromotionDecisionReason($rule, $performance, $requirements, $hasCompleteResults, $meetsAverageRule, $meetsFailureRule, $meetsCoreRule)
    ];
}

function buildPromotionDecisionReason($rule, $performance, $requirements, $hasCompleteResults, $meetsAverageRule, $meetsFailureRule, $meetsCoreRule){

    $reasons = [];

    if(!$hasCompleteResults){
        $reasons[] = "Incomplete results: {$performance['total_subjects']} of {$requirements['total_subjects']} subjects recorded.";
    }

    if(!$meetsAverageRule){
        $reasons[] = "Average below required minimum.";
    }

    if(!$meetsFailureRule){
        $reasons[] = "Too many failed subjects.";
    }

    if(!empty($rule['require_core_pass']) && !$meetsCoreRule){
        if((int)$performance['core_subjects'] < (int)$requirements['core_subjects']){
            $reasons[] = "Incomplete core subject results.";
        }else{
            $reasons[] = "One or more core subjects were failed.";
        }
    }

    if(empty($reasons)){
        return "Meets all promotion requirements.";
    }

    return implode(' ', $reasons);
}
