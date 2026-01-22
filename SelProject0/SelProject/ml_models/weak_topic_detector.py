"""
Weak Topic Detection Model
Analyzes student CT performance to identify weak areas
"""

import pandas as pd
import numpy as np
from sklearn.ensemble import RandomForestClassifier
from sklearn.preprocessing import StandardScaler
import joblib
import json
from pymongo import MongoClient

class WeakTopicDetector:
    def __init__(self):
        self.model = None
        self.scaler = StandardScaler()
        self.topics = []
        
    def prepare_data(self, student_submissions):
        """
        Prepare training data from student submissions
        """
        features = []
        labels = []
        
        for submission in student_submissions:
            # Extract features
            total_marks = submission.get('total_marks', 0)
            max_marks = submission.get('max_marks', 100)
            time_spent = submission.get('time_spent', 0)
            attempts = submission.get('attempts', 1)
            topic = submission.get('topic', 'general')
            
            # Calculate performance metrics
            accuracy = (total_marks / max_marks) * 100 if max_marks > 0 else 0
            speed = time_spent / max_marks if max_marks > 0 else 0
            
            # Feature vector
            feature_vector = [
                accuracy,
                speed,
                attempts,
                time_spent,
                total_marks
            ]
            
            # Label: 1 if weak (accuracy < 60%), 0 if strong
            label = 1 if accuracy < 60 else 0
            
            features.append(feature_vector)
            labels.append(label)
            
            if topic not in self.topics:
                self.topics.append(topic)
        
        return np.array(features), np.array(labels)
    
    def train(self, student_id):
        """
        Train the model on student's historical data
        """
        # Connect to MongoDB
        client = MongoClient('mongodb://localhost:27017/')
        db = client['ct_management_system']
        submissions = db['ct_submissions']
        
        # Get student's submissions
        student_submissions = list(submissions.find({'student_id': student_id}))
        
        if len(student_submissions) < 5:
            print("Not enough data to train. Need at least 5 submissions.")
            return False
        
        # Prepare data
        X, y = self.prepare_data(student_submissions)
        
        # Scale features
        X_scaled = self.scaler.fit_transform(X)
        
        # Train Random Forest
        self.model = RandomForestClassifier(
            n_estimators=100,
            max_depth=10,
            random_state=42
        )
        self.model.fit(X_scaled, y)
        
        # Save model
        joblib.dump(self.model, f'models/weak_topic_model_{student_id}.pkl')
        joblib.dump(self.scaler, f'models/scaler_{student_id}.pkl')
        
        print(f"Model trained successfully for student {student_id}")
        return True
    
    def predict_weak_topics(self, student_id):
        """
        Predict which topics are weak for the student
        """
        # Load model
        try:
            self.model = joblib.load(f'models/weak_topic_model_{student_id}.pkl')
            self.scaler = joblib.load(f'models/scaler_{student_id}.pkl')
        except FileNotFoundError:
            # Train if model doesn't exist
            if not self.train(student_id):
                return []
        
        # Connect to MongoDB
        client = MongoClient('mongodb://localhost:27017/')
        db = client['ct_management_system']
        submissions = db['ct_submissions']
        
        # Get recent submissions
        recent_submissions = list(submissions.find(
            {'student_id': student_id}
        ).sort('submitted_at', -1).limit(10))
        
        weak_topics = []
        
        for submission in recent_submissions:
            # Extract features
            total_marks = submission.get('total_marks', 0)
            max_marks = submission.get('max_marks', 100)
            time_spent = submission.get('time_spent', 0)
            attempts = submission.get('attempts', 1)
            topic = submission.get('topic', 'general')
            
            accuracy = (total_marks / max_marks) * 100 if max_marks > 0 else 0
            speed = time_spent / max_marks if max_marks > 0 else 0
            
            feature_vector = [[accuracy, speed, attempts, time_spent, total_marks]]
            feature_scaled = self.scaler.transform(feature_vector)
            
            # Predict
            is_weak = self.model.predict(feature_scaled)[0]
            confidence = self.model.predict_proba(feature_scaled)[0][1]
            
            if is_weak == 1 and confidence > 0.6:
                weak_topics.append({
                    'topic': topic,
                    'confidence': float(confidence),
                    'accuracy': accuracy,
                    'recommendation': self.get_recommendation(accuracy)
                })
        
        return weak_topics
    
    def get_recommendation(self, accuracy):
        """
        Generate recommendation based on accuracy
        """
        if accuracy < 40:
            return "Focus: Review fundamentals and practice basic questions"
        elif accuracy < 60:
            return "Focus: Practice more problems and attempt past CTs"
        elif accuracy < 75:
            return "Focus: Work on time management and accuracy"
        else:
            return "Good! Try advanced level questions"

# Test the model
if __name__ == "__main__":
    detector = WeakTopicDetector()
    # Example: Train for a student
    # detector.train('student_id_here')
    # weak_topics = detector.predict_weak_topics('student_id_here')
    # print(weak_topics)