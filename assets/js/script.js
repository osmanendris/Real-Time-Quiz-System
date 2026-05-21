// Common JavaScript Functions

// Form validation
function validateForm(formId) {
    const form = document.getElementById(formId);
    const inputs = form.querySelectorAll('input[required], select[required], textarea[required]');
    
    for (let input of inputs) {
        if (!input.value.trim()) {
            alert(`Please fill in ${input.previousElementSibling?.textContent || 'this field'}`);
            input.focus();
            return false;
        }
    }
    return true;
}

// Toggle form tabs
function showFormTab(tabName) {
    // Update active tab
    document.querySelectorAll('.auth-tab').forEach(tab => {
        tab.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Show selected form
    document.getElementById('loginForm').style.display = tabName === 'login' ? 'block' : 'none';
    document.getElementById('registerForm').style.display = tabName === 'register' ? 'block' : 'none';
}

// Question type selection
function selectQuestionType(type) {
    // Update active type
    document.querySelectorAll('.type-card').forEach(card => {
        card.classList.remove('active');
    });
    event.target.closest('.type-card').classList.add('active');
    
    // Show/hide appropriate options
    document.querySelectorAll('.question-type-section').forEach(section => {
        section.style.display = 'none';
    });
    
    const section = document.getElementById(`${type}-options`);
    if (section) {
        section.style.display = 'block';
    }
    
    // Update required fields
    updateRequiredFields(type);
}

function updateRequiredFields(type) {
    // Reset all option fields
    document.querySelectorAll('.option-input').forEach(input => {
        input.required = false;
    });
    
    // Set required based on type
    if (type === 'mcq') {
        document.querySelectorAll('.option-input').forEach(input => {
            input.required = true;
        });
        document.getElementById('correct-mcq').required = true;
        document.getElementById('correct-short').required = false;
        document.getElementById('correct-blank').required = false;
    } else if (type === 'true_false') {
        document.getElementById('correct-tf').required = true;
        document.getElementById('correct-mcq').required = false;
        document.getElementById('correct-short').required = false;
    } else if (type === 'short_answer') {
        document.getElementById('correct-short').required = true;
        document.getElementById('correct-mcq').required = false;
        document.getElementById('correct-blank').required = false;
    } else if (type === 'fill_blank') {
        document.getElementById('correct-blank').required = true;
        document.getElementById('correct-mcq').required = false;
        document.getElementById('correct-short').required = false;
    }
}

// Timer for quiz
class QuizTimer {
    constructor(durationInMinutes, displayElementId) {
        this.duration = durationInMinutes * 60; // Convert to seconds
        this.displayElement = document.getElementById(displayElementId);
        this.timeLeft = this.duration;
        this.interval = null;
    }
    
    start() {
        this.updateDisplay();
        this.interval = setInterval(() => {
            this.timeLeft--;
            this.updateDisplay();
            
            if (this.timeLeft <= 0) {
                this.stop();
                // Auto submit form
                document.getElementById('quizForm')?.submit();
            }
        }, 1000);
    }
    
    stop() {
        if (this.interval) {
            clearInterval(this.interval);
        }
    }
    
    updateDisplay() {
        const minutes = Math.floor(this.timeLeft / 60);
        const seconds = this.timeLeft % 60;
        this.displayElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
        
        // Change color when time is running out
        if (this.timeLeft < 300) { // Less than 5 minutes
            this.displayElement.style.color = '#ff4444';
        }
    }
}

// Auto-save quiz answers
function setupAutoSave(attemptId) {
    const form = document.getElementById('quizForm');
    if (!form) return;
    
    // Load saved answers
    const saved = localStorage.getItem(`quiz_${attemptId}`);
    if (saved) {
        const answers = JSON.parse(saved);
        Object.keys(answers).forEach(name => {
            const input = form.querySelector(`[name="${name}"]`);
            if (input) {
                if (input.type === 'radio') {
                    const radio = form.querySelector(`[name="${name}"][value="${answers[name]}"]`);
                    if (radio) radio.checked = true;
                } else {
                    input.value = answers[name];
                }
            }
        });
    }
    
    // Save on change
    form.addEventListener('input', () => {
        const formData = new FormData(form);
        const answers = {};
        for (let [name, value] of formData.entries()) {
            answers[name] = value;
        }
        localStorage.setItem(`quiz_${attemptId}`, JSON.stringify(answers));
    });
    
    // Clear on submit
    form.addEventListener('submit', () => {
        localStorage.removeItem(`quiz_${attemptId}`);
    });
}

// Option selection highlighting
function setupOptionSelection() {
    document.querySelectorAll('.option-card').forEach(card => {
        card.addEventListener('click', function() {
            // Remove selected from siblings
            const questionName = this.querySelector('input')?.name;
            if (questionName) {
                document.querySelectorAll(`[name="${questionName}"]`).forEach(radio => {
                    radio.closest('.option-card')?.classList.remove('selected');
                });
            }
            // Add selected to clicked
            this.classList.add('selected');
        });
    });
}

// Character counter for textareas
function setupCharacterCounters() {
    document.querySelectorAll('textarea[maxlength]').forEach(textarea => {
        const counter = document.createElement('div');
        counter.className = 'char-counter';
        counter.style.fontSize = '0.8rem';
        counter.style.color = '#666';
        counter.style.marginTop = '5px';
        textarea.parentNode.appendChild(counter);
        
        function updateCounter() {
            const remaining = textarea.maxLength - textarea.value.length;
            counter.textContent = `${remaining} characters remaining`;
            counter.style.color = remaining < 50 ? '#ff4444' : '#666';
        }
        
        textarea.addEventListener('input', updateCounter);
        updateCounter();
    });
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', function() {
    // Setup character counters
    setupCharacterCounters();
    
    // Setup option selection
    setupOptionSelection();
    
    // Initialize first question type
    if (document.querySelector('.type-card')) {
        document.querySelector('.type-card').classList.add('active');
        const firstType = document.querySelector('.type-card').getAttribute('data-type');
        selectQuestionType(firstType);
    }
    
    // Focus first input in forms
    const form = document.querySelector('form');
    if (form) {
        const firstInput = form.querySelector('input, select, textarea');
        if (firstInput) firstInput.focus();
    }
});

// Confirmation for delete actions
function confirmDelete(message = 'Are you sure you want to delete this?') {
    return confirm(message);
}

// Show/hide loading spinner
function showLoading() {
    document.getElementById('loading')?.classList.remove('hidden');
}

function hideLoading() {
    document.getElementById('loading')?.classList.add('hidden');
}