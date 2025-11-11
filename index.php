<?php
// --- LÓGICA PARA SELECCIONAR PREGUNTAS ALEATORIAS ---

// 1. Cargar todas las preguntas desde el archivo JSON
 $all_questions_json = file_get_contents('preguntas.json');
 $all_questions = json_decode($all_questions_json, true);

// 2. Seleccionar 5 claves (IDs) aleatorias del array de preguntas
// Aseguramos que no haya duplicados en la selección
 $random_keys = array_rand($all_questions, 5);

// 3. Crear un nuevo array solo con las preguntas seleccionadas
 $selected_questions = [];
foreach ($random_keys as $key) {
    $selected_questions[] = $all_questions[$key];
}

// 4. Codificar este nuevo array a formato JSON para pasarlo a JavaScript
 $quiz_data_json = json_encode($selected_questions);

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Examen de Electrónica</title>
    <style>
        body { font-family: sans-serif; line-height: 1.6; padding: 20px; background-color: #f4f4f4; }
        .container { max-width: 800px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1, h2 { text-align: center; color: #333; }
        .question-block { margin-bottom: 25px; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .question-block p { font-weight: bold; font-size: 1.1em; }
        .options label { display: block; margin-left: 25px; padding: 5px 0; cursor: pointer; }
        .submit-btn { display: block; width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 5px; font-size: 1.2em; cursor: pointer; transition: background-color 0.3s; }
        .submit-btn:hover { background-color: #0056b3; }
        .submit-btn:disabled { background-color: #6c757d; cursor: not-allowed; }
        #resultContainer { margin-top: 20px; padding: 15px; border-radius: 5px; }
        .correct { color: #28a745; }
        .incorrect { color: #dc3545; }
        .result-item { margin-bottom: 15px; padding: 10px; border-left: 4px solid #ccc; }
        .result-item.correct { border-left-color: #28a745; background-color: #f0fff4; }
        .result-item.incorrect { border-left-color: #dc3545; background-color: #fff0f0; }
        .score { font-size: 1.5em; font-weight: bold; text-align: center; margin-bottom: 20px; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>

    <div class="container">
        <h1>Examen de Electrónica Básica</h1>
        <p><em>Se han seleccionado 5 preguntas al azar de nuestro banco de preguntas.</em></p>
        <form id="quizForm">
            <div id="quizContainer">
                <!-- Las preguntas se cargarán aquí con JavaScript -->
            </div>
            <button type="submit" class="submit-btn">Enviar Respuestas</button>
        </form>
        <div id="resultContainer"></div>
    </div>

    <script>
        // 1. Cargar las preguntas seleccionadas aleatoriamente desde PHP
        const questions = <?php echo $quiz_data_json; ?>;

        const quizContainer = document.getElementById('quizContainer');
        const resultContainer = document.getElementById('resultContainer');
        const quizForm = document.getElementById('quizForm');

        // 2. Función para mostrar las preguntas en el HTML
        function displayQuestions() {
            questions.forEach(q => {
                const questionBlock = document.createElement('div');
                questionBlock.className = 'question-block';

                const questionText = document.createElement('p');
                questionText.textContent = `${q.id}. ${q.question}`;
                questionBlock.appendChild(questionText);

                const optionsDiv = document.createElement('div');
                optionsDiv.className = 'options';

                for (const key in q.options) {
                    const label = document.createElement('label');
                    const input = document.createElement('input');
                    input.type = 'radio';
                    input.name = `pregunta_${q.id}`;
                    input.value = key;
                    input.required = true;
                    label.appendChild(input);
                    label.appendChild(document.createTextNode(`${key}. ${q.options[key]}`));
                    optionsDiv.appendChild(label);
                }
                questionBlock.appendChild(optionsDiv);
                quizContainer.appendChild(questionBlock);
            });
        }

        // 3. Manejar el envío del formulario
        quizForm.addEventListener('submit', function(event) {
            event.preventDefault();

            const userAnswers = {};
            questions.forEach(q => {
                const selectedOption = document.querySelector(`input[name="pregunta_${q.id}"]:checked`);
                if (selectedOption) {
                    userAnswers[q.id] = selectedOption.value;
                }
            });

            // Enviar respuestas Y las preguntas originales para la evaluación correcta
            evaluateAnswers(userAnswers, questions);
        });

        // 4. Función para enviar las respuestas a evaluar.php usando Fetch API
        async function evaluateAnswers(answers, originalQuestions) {
            // Mostrar mensaje de carga y deshabilitar botón
            resultContainer.innerHTML = '<p>Evaluando...</p>';
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Evaluando...';
            
            try {
                const response = await fetch('evaluar.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    // Enviamos un objeto con las respuestas y las preguntas originales
                    body: JSON.stringify({
                        answers: answers,
                        questions: originalQuestions
                    })
                });
                
                if (!response.ok) {
                    throw new Error('Error en la respuesta del servidor');
                }
                
                const results = await response.json();
                displayResults(results);
                
            } catch (error) {
                resultContainer.innerHTML = `<p class="incorrect">Error al evaluar las respuestas: ${error.message}</p>`;
                submitBtn.disabled = false;
                submitBtn.textContent = 'Enviar Respuestas';
            }
        }

        // 5. Función para mostrar los resultados
        function displayResults(results) {
            resultContainer.innerHTML = '';
            
            // Mostrar puntuación total
            const scoreDiv = document.createElement('div');
            scoreDiv.className = 'score';
            const percentage = Math.round((results.score / results.total) * 100);
            scoreDiv.innerHTML = `Tu puntuación: <span class="${percentage >= 60 ? 'correct' : 'incorrect'}">${results.score} de ${results.total}</span> (${percentage}%)`;
            resultContainer.appendChild(scoreDiv);
            
            // Mostrar resultados por pregunta
            results.details.forEach(detail => {
                const resultItem = document.createElement('div');
                resultItem.className = `result-item ${detail.correct ? 'correct' : 'incorrect'}`;
                
                const questionText = document.createElement('p');
                questionText.innerHTML = `<strong>Pregunta ${detail.id}:</strong> ${detail.question}`;
                resultItem.appendChild(questionText);
                
                const userAnswerText = document.createElement('p');
                userAnswerText.textContent = `Tu respuesta: ${detail.userAnswer}`;
                resultItem.appendChild(userAnswerText);
                
                if (!detail.correct) {
                    const correctAnswerText = document.createElement('p');
                    correctAnswerText.textContent = `Respuesta correcta: ${detail.correctAnswer}`;
                    resultItem.appendChild(correctAnswerText);
                }
                
                resultContainer.appendChild(resultItem);
            });
            
            // Deshabilitar todos los inputs del formulario
            const inputs = quizForm.querySelectorAll('input[type="radio"]');
            inputs.forEach(input => input.disabled = true);
            
            const submitBtn = document.querySelector('.submit-btn');
            submitBtn.textContent = 'Evaluación Completada';
        }

        // Inicializar el cuestionario cuando la página carga
        document.addEventListener('DOMContentLoaded', displayQuestions);
    </script>
</body>
</html>