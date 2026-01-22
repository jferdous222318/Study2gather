"""
Study Time Optimizer
Suggests optimal study times based on mood, routine, and performance patterns
"""

import pandas as pd
import numpy as np
from datetime import datetime, timedelta
from pymongo import MongoClient
from sklearn.cluster import KMeans
import joblib

class StudyTimeOptimizer:
    def __init__(self):
        self.client = MongoClient('mongodb://localhost:27017/')
        self.db = self.client['ct_management_system']
        self.model = None
    
    def analyze_performance_patterns(self, student_id):
        """
        Analyze when student performs best
        """
        submissions = self.db['ct_submissions']
        moods = self.db['student_moods']
        
        # Get all submissions with timestamps
        student_submissions = list(submissions.find({'student_id': student_id}))
        student_moods = list(moods.find({'student_id': student_id}))
        
        performance_data = []
        
        for submission in student_submissions:
            submit_time = submission.get('submitted_at')
            if not submit_time:
                continue
            
            hour = submit_time.hour
            day_of_week = submit_time.weekday()
            
            score = (submission.get('total_marks', 0) / submission.get('max_marks', 100)) * 100
            
            # Find mood around that time
            mood_score = self.get_mood_score(student_moods, submit_time)
            
            performance_data.append({
                'hour': hour,
                'day': day_of_week,
                'score': score,
                'mood_score': mood_score
            })
        
        return pd.DataFrame(performance_data)
    
    def get_mood_score(self, moods, timestamp):
        """
        Convert mood to numeric score
        """
        mood_mapping = {
            'happy': 5,
            'excited': 5,
            'neutral': 3,
            'stressed': 2,
            'sad': 1
        }
        
        # Find closest mood entry
        closest_mood = None
        min_diff = timedelta(days=365)
        
        for mood in moods:
            mood_time = mood.get('date')
            if mood_time:
                diff = abs(mood_time - timestamp)
                if diff < min_diff:
                    min_diff = diff
                    closest_mood = mood.get('mood', 'neutral')
        
        return mood_mapping.get(closest_mood, 3)
    
    def suggest_optimal_times(self, student_id):
        """
        Suggest best study times for student
        """
        df = self.analyze_performance_patterns(student_id)
        
        if df.empty or len(df) < 5:
            return self.default_suggestions()
        
        # Find best performing hours
        hourly_performance = df.groupby('hour')['score'].mean().sort_values(ascending=False)
        
        # Find best days
        daily_performance = df.groupby('day')['score'].mean().sort_values(ascending=False)
        
        # Get routine data
        routines = self.db['student_routines']
        routine = routines.find_one({'student_id': student_id})
        
        suggestions = {
            'best_hours': [],
            'best_days': [],
            'personalized_schedule': [],
            'insights': []
        }
        
        # Top 3 best hours
        for hour, score in hourly_performance.head(3).items():
            time_str = f"{hour:02d}:00"
            suggestions['best_hours'].append({
                'time': time_str,
                'avg_performance': float(score),
                'recommendation': self.get_time_recommendation(hour)
            })
        
        # Best days
        day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
        for day, score in daily_performance.head(3).items():
            suggestions['best_days'].append({
                'day': day_names[day],
                'avg_performance': float(score)
            })
        
        # Generate personalized schedule
        if routine:
            wake_time = routine.get('wake_time', '07:00')
            sleep_time = routine.get('sleep_time', '23:00')
            productive_time = routine.get('productive_time', 'morning')
            energy_level = routine.get('energy_level', 'medium')
            
            schedule = self.create_personalized_schedule(
                wake_time, sleep_time, productive_time, 
                energy_level, hourly_performance
            )
            suggestions['personalized_schedule'] = schedule
        
        # Add insights
        suggestions['insights'] = self.generate_insights(df, hourly_performance, daily_performance)
        
        return suggestions
    
    def create_personalized_schedule(self, wake_time, sleep_time, productive_time, energy_level, performance_data):
        """
        Create hour-by-hour study schedule
        """
        schedule = []
        
        wake_hour = int(wake_time.split(':')[0])
        sleep_hour = int(sleep_time.split(':')[0])
        
        # Get top 2 best performing hours
        best_hours = performance_data.head(2).index.tolist()
        
        for hour in range(wake_hour, sleep_hour):
            if hour in best_hours:
                activity = "🎯 PRIME STUDY TIME - Focus on difficult topics"
                priority = "high"
            elif hour in [wake_hour, wake_hour + 1]:
                activity = "☀️ Morning routine & light review"
                priority = "low"
            elif hour in [12, 13]:
                activity = "🍽️ Lunch break"
                priority = "break"
            elif hour in [sleep_hour - 2, sleep_hour - 1]:
                activity = "🌙 Wind down, light reading"
                priority = "low"
            elif energy_level == 'high':
                activity = "📚 Study session - moderate difficulty"
                priority = "medium"
            elif energy_level == 'low':
                activity = "📖 Review notes, practice easy problems"
                priority = "low"
            else:
                activity = "📝 Practice problems & revision"
                priority = "medium"
            
            schedule.append({
                'time': f"{hour:02d}:00",
                'activity': activity,
                'priority': priority
            })
        
        return schedule
    
    def get_time_recommendation(self, hour):
        """
        Get recommendation for specific hour
        """
        if 6 <= hour < 9:
            return "Morning fresh mind - Great for learning new concepts"
        elif 9 <= hour < 12:
            return "Peak productivity - Solve complex problems"
        elif 12 <= hour < 14:
            return "Post-lunch dip - Take a break or do light tasks"
        elif 14 <= hour < 17:
            return "Afternoon energy - Good for practice and revision"
        elif 17 <= hour < 20:
            return "Evening focus - Review and consolidate learning"
        elif 20 <= hour < 23:
            return "Night time - Light study or relaxation"
        else:
            return "Rest time - Sleep is important for memory consolidation"
    
    def generate_insights(self, df, hourly, daily):
        """
        Generate actionable insights
        """
        insights = []
        
        # Best time insight
        best_hour = hourly.idxmax()
        insights.append(f"You perform best around {best_hour:02d}:00 hours")
        
        # Worst time insight
        worst_hour = hourly.idxmin()
        insights.append(f"Avoid studying around {worst_hour:02d}:00 hours or take more breaks")
        
        # Day pattern
        day_names = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']
        best_day = day_names[daily.idxmax()]
        insights.append(f"You're most productive on {best_day}s")
        
        # Performance trend
        avg_score = df['score'].mean()
        if avg_score > 75:
            insights.append("Great performance! Consider tackling harder challenges")
        elif avg_score > 50:
            insights.append("Good progress! Focus on consistency and weak topics")
        else:
            insights.append("Need improvement. Focus on fundamentals and practice regularly")
        
        return insights
    
    def default_suggestions(self):
        """
        Default suggestions when no data available
        """
        return {
            'best_hours': [
                {'time': '08:00', 'recommendation': 'Morning - Fresh mind for new concepts'},
                {'time': '15:00', 'recommendation': 'Afternoon - Good for practice'},
                {'time': '19:00', 'recommendation': 'Evening - Review session'}
            ],
            'best_days': [
                {'day': 'Tuesday', 'note': 'Generally productive mid-week'},
                {'day': 'Thursday', 'note': 'Good momentum before weekend'},
                {'day': 'Saturday', 'note': 'Weekend deep study'}
            ],
            'insights': [
                'Start building your study pattern',
                'Consistency is key',
                'Track your mood and performance'
            ]
        }

if __name__ == "__main__":
    optimizer = StudyTimeOptimizer()
    # suggestions = optimizer.suggest_optimal_times('student_id_here')
    # print(suggestions)