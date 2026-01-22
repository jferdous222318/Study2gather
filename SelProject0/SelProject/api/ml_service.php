<?php
/**
 * ML Service Integration
 * Connects PHP to Python ML API
 */

class MLService {
    private $api_url = 'http://localhost:5000';
    
    public function detectWeakTopics($student_id) {
        return $this->makeRequest('/api/detect_weak_topics', [
            'student_id' => $student_id
        ]);
    }
    
    public function generatePersonalizedQuiz($student_id, $num_questions = 10) {
        return $this->makeRequest('/api/generate_quiz', [
            'student_id' => $student_id,
            'num_questions' => $num_questions
        ]);
    }
    
    public function getOptimalStudyTimes($student_id) {
        return $this->makeRequest('/api/optimize_study_time', [
            'student_id' => $student_id
        ]);
    }
    
    public function getInstantFeedback($question_id, $student_answer, $correct_answer, $topic) {
        return $this->makeRequest('/api/instant_feedback', [
            'question_id' => $question_id,
            'answer' => $student_answer,
            'correct_answer' => $correct_answer,
            'topic' => $topic
        ]);
    }
    
    private function makeRequest($endpoint, $data) {
        $ch = curl_init($this->api_url . $endpoint);
        
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        
        curl_close($ch);
        
        if ($http_code !== 200) {
            return ['error' => 'ML service unavailable'];
        }
        
        return json_decode($response, true);
    }
}
?>