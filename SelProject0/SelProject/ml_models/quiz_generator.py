"""
Personalized Quiz Generator
Generates customized quizzes based on student's weak areas
"""

import numpy as np
from pymongo import MongoClient
from weak_topic_detector import WeakTopicDetector
from difficulty_predictor import DifficultyPredictor
import random

class PersonalizedQuizGenerator:
    def __init__(self):
        self.weak_detector = WeakTopicDetector()
        self.difficulty_predictor = DifficultyPredictor()
        self.client = MongoClient('mongodb://localhost:27017/')
        self.db = self.client['ct_management_system']
    
    def generate_quiz(self, student_id, num_questions=10):
        """
        Generate personalized quiz for student
        """
        print(f"Generating personalized quiz for student {student_id}...")
        
        # Step 1: Detect weak topics
        weak_topics = self.weak_detector.predict_weak_topics(student_id)
        
        if not weak_topics:
            print("No weak topics found. Generating general quiz.")
            return self.generate_general_quiz(num_questions)
        
        # Step 2: Get student's current performance level
        student_level = self.get_student_level(student_id)
        
        # Step 3: Select questions from weak topics
        selected_questions = []
        
        questions_collection = self.db['questions']
        
        # Allocate questions proportionally to weakness
        for weak_topic in weak_topics[:3]:  # Focus on top 3 weak topics
            topic_name = weak_topic['topic']
            confidence = weak_topic['confidence']
            
            # More questions for weaker topics
            num_from_topic = int(num_questions * (confidence / sum([t['confidence'] for t in weak_topics[:3]])))
            
            # Get questions from this topic
            topic_questions = list(questions_collection.find({
                'topic': topic_name,
                'difficulty_level': student_level
            }).limit(num_from_topic))
            
            selected_questions.extend(topic_questions)
        
        # Fill remaining slots with mixed difficulty
        while len(selected_questions) < num_questions:
            filler_questions = list(questions_collection.aggregate([
                {'$sample': {'size': num_questions - len(selected_questions)}}
            ]))
            selected_questions.extend(filler_questions)
        
        # Shuffle questions
        random.shuffle(selected_questions)
        
        quiz = {
            'student_id': student_id,
            'questions': selected_questions[:num_questions],
            'weak_topics_targeted': [t['topic'] for t in weak_topics[:3]],
            'difficulty_level': student_level,
            'total_questions': num_questions
        }
        
        return quiz
    
    def get_student_level(self, student_id):
        """
        Determine student's current level based on past performance
        """
        submissions = self.db['ct_submissions']
        
        recent_submissions = list(submissions.find(
            {'student_id': student_id}
        ).sort('submitted_at', -1).limit(5))
        
        if not recent_submissions:
            return 'medium'
        
        avg_score = np.mean([
            (s.get('total_marks', 0) / s.get('max_marks', 100)) * 100
            for s in recent_submissions
        ])
        
        if avg_score < 50:
            return 'easy'
        elif avg_score < 75:
            return 'medium'
        else:
            return 'hard'
    
    def generate_general_quiz(self, num_questions):
        """
        Generate general quiz when no weak topics detected
        """
        questions_collection = self.db['questions']
        
        questions = list(questions_collection.aggregate([
            {'$sample': {'size': num_questions}}
        ]))
        
        return {
            'questions': questions,
            'weak_topics_targeted': [],
            'difficulty_level': 'mixed',
            'total_questions': num_questions
        }

if __name__ == "__main__":
    generator = PersonalizedQuizGenerator()
    # quiz = generator.generate_quiz('student_id_here', 10)
    # print(quiz)