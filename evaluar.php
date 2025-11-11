<?php
// Establecer el encabezado para devolver JSON
header('Content-Type: application/json');

// Obtener los datos enviados desde JavaScript (en formato JSON)
 $data = json_decode(file_get_contents('php://input'), true);

// Verificar que los datos necesarios existen
if (!isset($data['answers']) || !isset($data['questions'])) {
    echo json_encode(['error' => 'Datos incompletos.']);
    exit;
}

 $answers = $data['answers'];
 $questions = $data['questions'];

 $results = [
    'score' => 0,
    'total' => count($questions),
    'details' => []
];

foreach ($questions as $question) {
    $questionId = $question['id'];
    // Usar la clave correcta del JSON: 'correct_answer'
    $correctAnswerKey = $question['correct_answer']; 
    $userAnswerKey = isset($answers[$questionId]) ? $answers[$questionId] : null;
    
    $isCorrect = ($userAnswerKey === $correctAnswerKey);
    
    if ($isCorrect) {
        $results['score']++;
    }
    
    // Obtener el texto de las respuestas para mostrarlas
    $correctAnswerText = $question['options'][$correctAnswerKey] ?? 'No definida';
    $userAnswerText = 'No respondida';
    if ($userAnswerKey && isset($question['options'][$userAnswerKey])) {
        $userAnswerText = $question['options'][$userAnswerKey];
    }

    $results['details'][] = [
        'id' => $questionId,
        'question' => $question['question'],
        'userAnswer' => $userAnswerText,
        'correctAnswer' => $correctAnswerText,
        'correct' => $isCorrect
    ];
}

// Devolver los resultados en formato JSON
echo json_encode($results);
?>