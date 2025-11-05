# Student Portal Chatbot - Complete Setup Guide

## 📋 Prerequisites

1. **XAMPP** - Already installed (running PHP)
2. **Python 3.8+** - Need to install
3. **pip** - Python package manager (comes with Python)

---

## 🚀 Step-by-Step Installation

### Step 1: Install Python

1. **Download Python:**
   - Go to https://www.python.org/downloads/
   - Download Python 3.9 or higher
   - **IMPORTANT:** During installation, CHECK the box "Add Python to PATH"

2. **Verify Installation:**
   ```bash
   python --version
   # Should show: Python 3.x.x
   
   pip --version
   # Should show pip version
   ```

---

### Step 2: Create Project Structure

Create a folder structure like this in your XAMPP `htdocs`:

```
student_portal/
├── config/
│   ├── config.php
│   ├── Database.php
│   └── db.php
├── public/
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   └── logout.php
├── admin/
│   └── admin_add_student.php
└── chatbot/
    ├── training_data.json          (NEW)
    ├── train_chatbot.py           (NEW)
    ├── chatbot_predict.py         (NEW)
    ├── chatbot_api.php            (NEW)
    ├── requirements.txt           (NEW)
    └── models/                     (will be created automatically)
```

---

### Step 3: Install Python Dependencies

1. **Open Command Prompt/Terminal**

2. **Navigate to chatbot folder:**
   ```bash
   cd C:\xampp\htdocs\student_portal\chatbot
   ```

3. **Install required packages:**
   ```bash
   pip install -r requirements.txt
   ```

   This will install:
   - TensorFlow (for neural networks)
   - NLTK (for natural language processing)
   - NumPy (for numerical operations)
   - Keras (deep learning library)

4. **Wait for installation** (may take 5-10 minutes)

---

### Step 4: Train the Chatbot Model

1. **Make sure you're in the chatbot folder:**
   ```bash
   cd C:\xampp\htdocs\student_portal\chatbot
   ```

2. **Run the training script:**
   ```bash
   python train_chatbot.py
   ```

3. **What happens:**
   - Downloads NLTK data (punkt, wordnet)
   - Processes training data
   - Trains neural network (200 epochs)
   - Creates 3 files:
     - `chatbot_model.h5` - The trained model
     - `words.pkl` - Vocabulary
     - `classes.pkl` - Intent categories

4. **Training should take 2-5 minutes**

5. **Look for:** ✅ "Training completed successfully!"

---

### Step 5: Test the Chatbot (Command Line)

Before integrating with PHP, test if it works:

```bash
python chatbot_predict.py "Hello"
```

**Expected output:**
```json
{"response": "Hello! I'm your student portal assistant. How can I help you today?"}
```

Try more:
```bash
python chatbot_predict.py "How do I view my units"
python chatbot_predict.py "What are credit hours"
python chatbot_predict.py "Thanks"
```

---

### Step 6: Configure PHP API

1. **Open `chatbot_api.php`**

2. **Find this line (around line 28):**
   ```php
   $pythonPath = 'python';
   ```

3. **Change based on your system:**
   
   **For Windows (if 'python' doesn't work):**
   ```php
   $pythonPath = 'C:\\Python39\\python.exe'; // Adjust version
   ```
   
   **For Mac/Linux:**
   ```php
   $pythonPath = 'python3';
   ```

4. **Verify Python path** in command prompt:
   ```bash
   where python     # Windows
   which python3    # Mac/Linux
   ```

---

### Step 7: Update Dashboard.php

Replace the `sendMessage()` function in `dashboard.php` with this:

```javascript
// Send message function
function sendMessage() {
    const message = chatInput.value.trim();
    if (message === '') return;

    // Add user message
    addMessage(message, 'user');
    chatInput.value = '';

    // Show typing indicator
    showTypingIndicator();

    // Send to API
    fetch('chatbot_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ message: message })
    })
    .then(response => response.json())
    .then(data => {
        hideTypingIndicator();
        if (data.error) {
            addMessage('Sorry, I encountered an error: ' + data.error, 'bot');
        } else {
            addMessage(data.response, 'bot');
        }
    })
    .catch(error => {
        hideTypingIndicator();
        addMessage('Sorry, I could not connect to the server.', 'bot');
        console.error('Error:', error);
    });
}
```

---

### Step 8: Move chatbot_api.php

Move `chatbot_api.php` to the `public` folder:
```
student_portal/public/chatbot_api.php
```

Or update the fetch URL in dashboard.php to:
```javascript
fetch('../chatbot/chatbot_api.php', {
```

---

### Step 9: Test the Complete System

1. **Start XAMPP** (Apache and MySQL)

2. **Open browser:** `http://localhost/student_portal/public/dashboard.php`

3. **Login with your credentials**

4. **Click the chatbot button** (bottom-right corner)

5. **Test messages:**
   - "Hello"
   - "How do I view my units?"
   - "What are credit hours?"
   - "Thanks"

---

## 🐛 Troubleshooting

### Problem: "python is not recognized"

**Solution:**
- Reinstall Python with "Add to PATH" checked
- Or use full path in `chatbot_api.php`

### Problem: "ModuleNotFoundError: No module named 'tensorflow'"

**Solution:**
```bash
pip install tensorflow nltk numpy keras
```

### Problem: "Permission denied" or "Access denied"

**Solution:**
- Run Command Prompt as Administrator
- Check file permissions in chatbot folder

### Problem: Chatbot returns empty response

**Solution:**
- Check if model files exist (`chatbot_model.h5`, `words.pkl`, `classes.pkl`)
- Re-run training: `python train_chatbot.py`

### Problem: Training takes too long or crashes

**Solution:**
- Reduce epochs in `train_chatbot.py` (line ~120): change `epochs=200` to `epochs=100`
- Close other programs to free memory

### Problem: "shell_exec is disabled"

**Solution:**
- Open `php.ini` in XAMPP
- Find `disable_functions`
- Remove `shell_exec` from the list
- Restart Apache

---

## 📊 How It Works

### Training Phase:
1. `training_data.json` - Contains questions and answers
2. `train_chatbot.py` - Processes data and trains neural network
3. Creates model files for prediction

### Prediction Phase:
1. User types message in chatbot
2. JavaScript sends to `chatbot_api.php`
3. PHP calls `chatbot_predict.py` with the message
4. Python loads model and predicts intent
5. Returns response
6. PHP sends back to frontend
7. Display in chat window

---

## 🎯 Next Steps

### Expand Training Data:
Edit `training_data.json` to add more intents:
```json
{
  "tag": "your_new_topic",
  "patterns": [
    "Question 1",
    "Question 2"
  ],
  "responses": [
    "Answer 1",
    "Answer 2"
  ]
}
```

Then re-train:
```bash
python train_chatbot.py
```

### Improve Accuracy:
- Add more training examples
- Increase epochs (more training iterations)
- Add more varied patterns for each intent

---

## 📝 File Descriptions

| File | Purpose |
|------|---------|
| `training_data.json` | Training dataset with questions/answers |
| `train_chatbot.py` | Trains the ML model |
| `chatbot_predict.py` | Makes predictions using trained model |
| `chatbot_api.php` | PHP endpoint connecting frontend to Python |
| `chatbot_model.h5` | Trained neural network model |
| `words.pkl` | Vocabulary for the model |
| `classes.pkl` | Intent categories |

---

## ✅ Success Checklist

- [ ] Python installed and in PATH
- [ ] Dependencies installed (`pip install -r requirements.txt`)
- [ ] Training completed successfully
- [ ] Test prediction works (`python chatbot_predict.py "hello"`)
- [ ] PHP can call Python (check `chatbot_api.php`)
- [ ] Chatbot responds in dashboard

---

## 🎉 You're Done!

Your chatbot is now ready! Users can ask questions and get intelligent responses based on your training data.

**Need help?** Check the troubleshooting section or feel free to ask!