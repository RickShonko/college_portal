"""
Student Portal Chatbot - Prediction Script
This script loads the trained model and predicts responses
Can be called from PHP via command line
"""

import json
import pickle
import random
import numpy as np
import nltk
from nltk.stem import WordNetLemmatizer
import sys
import os

# Suppress TensorFlow warnings
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'
os.environ['TF_ENABLE_ONEDNN_OPTS'] = '0'

# Suppress absl warnings
import absl.logging
absl.logging.set_verbosity(absl.logging.ERROR)

import tensorflow as tf
tf.get_logger().setLevel('ERROR')

import warnings
warnings.filterwarnings('ignore')

from tensorflow.keras.models import load_model

# Initialize
lemmatizer = WordNetLemmatizer()

# Get the directory where this script is located
script_dir = os.path.dirname(os.path.abspath(__file__))

# Load model and data files using absolute paths
try:
    model = load_model(os.path.join(script_dir, 'chatbot_model.h5'))
    intents = json.load(open(os.path.join(script_dir, 'training_data.json')))
    words = pickle.load(open(os.path.join(script_dir, 'words.pkl'), 'rb'))
    classes = pickle.load(open(os.path.join(script_dir, 'classes.pkl'), 'rb'))
except Exception as e:
    print(json.dumps({"error": f"Error loading model files: {str(e)}"}))
    sys.exit(1)

def clean_up_sentence(sentence):
    """Tokenize and lemmatize the sentence"""
    sentence_words = nltk.word_tokenize(sentence)
    sentence_words = [lemmatizer.lemmatize(word.lower()) for word in sentence_words]
    return sentence_words

def bag_of_words(sentence):
    """Convert sentence to bag of words array"""
    sentence_words = clean_up_sentence(sentence)
    bag = [0] * len(words)
    
    for w in sentence_words:
        for i, word in enumerate(words):
            if word == w:
                bag[i] = 1
    
    return np.array(bag)

def predict_class(sentence):
    """Predict the intent class of the sentence"""
    bow = bag_of_words(sentence)
    res = model.predict(np.array([bow]), verbose=0)[0]
    
    ERROR_THRESHOLD = 0.25
    results = [[i, r] for i, r in enumerate(res) if r > ERROR_THRESHOLD]
    
    # Sort by probability
    results.sort(key=lambda x: x[1], reverse=True)
    
    return_list = []
    for r in results:
        return_list.append({'intent': classes[r[0]], 'probability': str(r[1])})
    
    return return_list

def get_response(intents_list, intents_json):
    """Get a random response from the matched intent"""
    if len(intents_list) == 0:
        return "I'm not sure I understand. Could you rephrase that?"
    
    tag = intents_list[0]['intent']
    list_of_intents = intents_json['intents']
    
    for i in list_of_intents:
        if i['tag'] == tag:
            result = random.choice(i['responses'])
            return result
    
    return "I'm not sure I understand. Could you rephrase that?"

def chat(message):
    """Main chat function"""
    ints = predict_class(message)
    res = get_response(ints, intents)
    return res

if __name__ == "__main__":
    # Check if message was provided
    if len(sys.argv) < 2:
        print(json.dumps({"error": "No message provided"}))
        sys.exit(1)
    
    # Get message from command line argument
    user_message = ' '.join(sys.argv[1:])
    
    # Get response
    try:
        response = chat(user_message)
        # Return as JSON
        print(json.dumps({"response": response}))
    except Exception as e:
        print(json.dumps({"error": f"Prediction error: {str(e)}"}))
        sys.exit(1)