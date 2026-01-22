"""
Question Difficulty Predictor
Predicts question difficulty based on student performance patterns
"""

import pandas as pd
import numpy as np
from sklearn.ensemble import GradientBoostingRegressor
from sklearn.preprocessing import StandardScaler
import joblib
from pymongo import MongoClient

class DifficultyPredictor:
    def __init__(self):
        self.model = None
        self.scaler = StandardScaler()
    
    def prepare_training_data(self):
        """
        Prepare training data from all student performances
        """
        client = MongoClient('mongodb://localhost:27017/')
        db = client['ct_management_system']
        submissions = db['ct_submissions']
        
        features = []
        difficulties = []
        
        # Aggregate data from all submissions
        all_submissions = list(submissions.find())
        
        question_stats = {}
        
        for submission in all_submissions:
            answers = submission.get('answers', [])
            
            for answer in answers:
                q_id = answer.get('question_id')
                is_correct = answer.get('is_correct', False)
                time_taken = answer.get('time_taken', 0)
                
                if q_id not in question_stats:
                    question_stats[q_id] = {
                        'correct_count': 0,
                        'total_attempts': 0,
                        'avg_time': []
                    }
                
                question_stats[q_id]['total_attempts'] += 1
                if is_correct:
                    question_stats[q_id]['correct_count'] += 1
                question_stats[q_id]['avg_time'].append(time_taken)
        
        # Calculate difficulty for each question
        for q_id, stats in question_stats.items():
            if stats['total_attempts'] < 3:
                continue
            
            success_rate = stats['correct_count'] / stats['total_attempts']
            avg_time = np.mean(stats['avg_time'])
            
            # Features: success rate, avg time, attempt count
            feature_vector = [
                success_rate,
                avg_time,
                stats['total_attempts']
            ]
            
            # Difficulty score (0-100, higher = harder)
            difficulty = (1 - success_rate) * 100
            
            features.append(feature_vector)
            difficulties.append(difficulty)
        
        return np.array(features), np.array(difficulties)
    
    def train(self):
        """
        Train difficulty prediction model
        """
        print("Training difficulty predictor...")
        
        X, y = self.prepare_training_data()
        
        if len(X) < 10:
            print("Not enough questions data. Need at least 10 questions.")
            return False
        
        # Scale features
        X_scaled = self.scaler.fit_transform(X)
        
        # Train Gradient Boosting
        self.model = GradientBoostingRegressor(
            n_estimators=100,
            learning_rate=0.1,
            max_depth=5,
            random_state=42
        )
        self.model.fit(X_scaled, y)
        
        # Save model
        joblib.dump(self.model, 'models/difficulty_model.pkl')
        joblib.dump(self.scaler, 'models/difficulty_scaler.pkl')
        
        print("Difficulty predictor trained successfully!")
        return True
    
    def predict_difficulty(self, success_rate, avg_time, attempt_count):
        """
        Predict difficulty for a question
        """
        try:
            self.model = joblib.load('models/difficulty_model.pkl')
            self.scaler = joblib.load('models/difficulty_scaler.pkl')
        except FileNotFoundError:
            self.train()
        
        feature_vector = [[success_rate, avg_time, attempt_count]]
        feature_scaled = self.scaler.transform(feature_vector)
        
        difficulty = self.model.predict(feature_scaled)[0]
        
        # Classify difficulty
        if difficulty < 30:
            level = "Easy"
        elif difficulty < 60:
            level = "Medium"
        else:
            level = "Hard"
        
        return {
            'difficulty_score': float(difficulty),
            'level': level
        }

if __name__ == "__main__":
    predictor = DifficultyPredictor()
    predictor.train()