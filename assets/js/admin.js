// Функционал админ-панели
document.addEventListener('DOMContentLoaded', function() {
    // Переключение видимости форм
    const formToggles = document.querySelectorAll('.form-toggle');
    formToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const targetForm = document.getElementById(this.dataset.target);
            targetForm.classList.toggle('hidden');
        });
    });

    // Динамическое изменение формы при выборе "Работа + Папа"
    const categorySelect = document.querySelector('select[name="category_id"]');
    const membersCheckboxes = document.querySelectorAll('input[name="members[]"]');
    
    function checkWorkDadCombination() {
        const isWorkSelected = categorySelect.value === '1'; // ID работы
        const isDadSelected = Array.from(membersCheckboxes).some(cb => 
            cb.value === '1' && cb.checked // ID папы
        );
        
        if (isWorkSelected && isDadSelected) {
            showWorkTypeSelector();
        } else {
            hideWorkTypeSelector();
        }
    }
    
    function showWorkTypeSelector() {
        let selector = document.getElementById('work-type-selector');
        if (!selector) {
            selector = document.createElement('div');
            selector.id = 'work-type-selector';
            selector.innerHTML = `
                <div class="form-group">
                    <label>Тип работы:</label>
                    <select name="work_type" class="work-type-select">
                        <option value="">Выберите тип</option>
                        <option value="Дежурный">Дежурный</option>
                        <option value="Помогающий">Помогающий</option>
                        <option value="Хлебзавод">Хлебзавод</option>
                        <option value="МЧС">МЧС</option>
                    </select>
                </div>
            `;
            categorySelect.parentNode.appendChild(selector);
        }
    }
    
    function hideWorkTypeSelector() {
        const selector = document.getElementById('work-type-selector');
        if (selector) {
            selector.remove();
        }
    }
    
    // Слушатели изменений
    categorySelect.addEventListener('change', checkWorkDadCombination);
    membersCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', checkWorkDadCombination);
    });

    // Валидация форм
    const forms = document.querySelectorAll('.admin-form');
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            let isValid = true;
            const requiredFields = this.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.style.borderColor = 'red';
                } else {
                    field.style.borderColor = '';
                }
            });
            
            if (!isValid) {
                e.preventDefault();
                alert('Пожалуйста, заполните все обязательные поля');
            }
        });
    });

    // Preview выбранной даты
    const dateInputs = document.querySelectorAll('input[type="date"]');
    dateInputs.forEach(input => {
        input.addEventListener('change', function() {
            const preview = this.nextElementSibling;
            if (!preview || !preview.classList.contains('date-preview')) {
                const previewSpan = document.createElement('span');
                previewSpan.className = 'date-preview';
                previewSpan.style.marginLeft = '10px';
                previewSpan.style.color = '#666';
                this.parentNode.appendChild(previewSpan);
            }
            
            if (this.value) {
                const date = new Date(this.value);
                this.nextElementSibling.textContent = date.toLocaleDateString('ru-RU', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }
        });
    });
});

// Drag & Drop для задач (если нужно будет реализовать перетаскивание)
function initDragAndDrop() {
    const todoItems = document.querySelectorAll('.todo-item');
    
    todoItems.forEach(item => {
        item.draggable = true;
        
        item.addEventListener('dragstart', function(e) {
            e.dataTransfer.setData('text/plain', this.dataset.todoId);
            this.classList.add('dragging');
        });
        
        item.addEventListener('dragend', function() {
            this.classList.remove('dragging');
        });
    });
    
    const todoLists = document.querySelectorAll('.todos-list');
    
    todoLists.forEach(list => {
        list.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('drag-over');
        });
        
        list.addEventListener('dragleave', function() {
            this.classList.remove('drag-over');
        });
        
        list.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over');
            
            const todoId = e.dataTransfer.getData('text/plain');
            const draggedItem = document.querySelector(`[data-todo-id="${todoId}"]`);
            
            if (draggedItem && this !== draggedItem.parentNode) {
                this.appendChild(draggedItem);
                // Здесь можно отправить AJAX запрос для обновления БД
            }
        });
    });
}