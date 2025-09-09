/**
 * Sistema de Fila de Atendimento - Vexion
 * JavaScript Principal
 */

// Inicialização quando o DOM estiver carregado
document.addEventListener('DOMContentLoaded', function() {
    // Inicializar funcionalidades comuns
    initCommonFeatures();
    
    // Inicializar funcionalidades específicas da página
    const currentPage = getCurrentPage();
    switch(currentPage) {
        case 'dashboard':
            initDashboard();
            break;
        case 'fila':
            initFila();
            break;
        case 'atendimento':
            initAtendimento();
            break;
        case 'vendedores':
            initVendedores();
            break;
    }
});

// Função para obter a página atual
function getCurrentPage() {
    const urlParams = new URLSearchParams(window.location.search);
    return urlParams.get('page') || 'dashboard';
}

// Inicializar funcionalidades comuns
function initCommonFeatures() {
    // Auto-hide para alertas
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000); // 5 segundos
    });
    
    // Confirmação para ações perigosas
    const dangerButtons = document.querySelectorAll('.btn-danger');
    dangerButtons.forEach(button => {
        if (!button.hasAttribute('data-no-confirm')) {
            button.addEventListener('click', function(e) {
                if (!confirm('Tem certeza que deseja executar esta ação?')) {
                    e.preventDefault();
                }
            });
        }
    });
    
    // Loading em formulários
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.hasAttribute('data-no-loading')) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<div class="loading"></div> Processando...';
                submitBtn.disabled = true;
                
                // Restaurar após 10 segundos (fallback)
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 10000);
            }
        });
    });
}

// Inicializar funcionalidades do dashboard
function initDashboard() {
    // Auto-refresh das estatísticas a cada 5 minutos
    setInterval(() => {
        if (!document.hidden) {
            location.reload();
        }
    }, 300000); // 5 minutos
    
    // Animação dos números das estatísticas
    animateNumbers();
}

// Inicializar funcionalidades da fila
function initFila() {
    // Auto-refresh da fila a cada 30 segundos
    let refreshInterval = setInterval(() => {
        if (!document.hidden && !isUserInteracting()) {
            location.reload();
        }
    }, 30000);
    
    // Parar refresh quando usuário estiver interagindo
    let interactionTimer;
    document.addEventListener('mousedown', () => {
        clearInterval(refreshInterval);
        clearTimeout(interactionTimer);
    });
    
    document.addEventListener('mouseup', () => {
        interactionTimer = setTimeout(() => {
            refreshInterval = setInterval(() => {
                if (!document.hidden && !isUserInteracting()) {
                    location.reload();
                }
            }, 30000);
        }, 5000);
    });
}

// Inicializar funcionalidades do atendimento
function initAtendimento() {
    // Focar no primeiro campo
    const firstInput = document.querySelector('input[type="text"], input[type="email"]');
    if (firstInput) {
        firstInput.focus();
    }
    
    // Salvar dados no localStorage para recuperação
    const form = document.getElementById('atendimentoForm');
    if (form) {
        // Carregar dados salvos
        loadFormData(form);
        
        // Salvar dados a cada mudança
        const inputs = form.querySelectorAll('input, textarea, select');
        inputs.forEach(input => {
            input.addEventListener('input', () => saveFormData(form));
            input.addEventListener('change', () => saveFormData(form));
        });
        
        // Limpar dados ao submeter
        form.addEventListener('submit', () => clearFormData(form));
    }
}

// Inicializar funcionalidades dos vendedores
function initVendedores() {
    // Confirmação especial para sincronização
    const syncForms = document.querySelectorAll('form[action*="sincronizar"]');
    syncForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!confirm('Deseja sincronizar os vendedores com a API?\n\nIsso pode demorar alguns segundos.')) {
                e.preventDefault();
            }
        });
    });
}

// Função para verificar se usuário está interagindo
function isUserInteracting() {
    return document.activeElement && 
           (document.activeElement.tagName === 'INPUT' || 
            document.activeElement.tagName === 'TEXTAREA' || 
            document.activeElement.tagName === 'SELECT');
}

// Função para animar números nas estatísticas
function animateNumbers() {
    const numberElements = document.querySelectorAll('.stat-value');
    
    numberElements.forEach(element => {
        const finalValue = parseFloat(element.textContent.replace(/[^\d.-]/g, ''));
        
        if (!isNaN(finalValue) && finalValue > 0) {
            let currentValue = 0;
            const increment = finalValue / 50; // 50 steps
            const timer = setInterval(() => {
                currentValue += increment;
                if (currentValue >= finalValue) {
                    currentValue = finalValue;
                    clearInterval(timer);
                }
                
                // Manter formatação original
                if (element.textContent.includes('R$')) {
                    element.textContent = 'R$ ' + currentValue.toLocaleString('pt-BR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                } else if (element.textContent.includes('%')) {
                    element.textContent = currentValue.toFixed(1) + '%';
                } else {
                    element.textContent = Math.round(currentValue);
                }
            }, 20);
        }
    });
}

// Funções para salvar/carregar dados do formulário
function saveFormData(form) {
    const formData = new FormData(form);
    const data = {};
    
    for (let [key, value] of formData.entries()) {
        data[key] = value;
    }
    
    localStorage.setItem('form_' + form.id, JSON.stringify(data));
}

function loadFormData(form) {
    const savedData = localStorage.getItem('form_' + form.id);
    
    if (savedData) {
        const data = JSON.parse(savedData);
        
        for (let [key, value] of Object.entries(data)) {
            const input = form.querySelector(`[name="${key}"]`);
            if (input) {
                if (input.type === 'radio' || input.type === 'checkbox') {
                    if (input.value === value) {
                        input.checked = true;
                        input.dispatchEvent(new Event('change'));
                    }
                } else {
                    input.value = value;
                    input.dispatchEvent(new Event('input'));
                }
            }
        }
    }
}

function clearFormData(form) {
    localStorage.removeItem('form_' + form.id);
}

// Função para formatação de moeda
function formatMoney(value) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL'
    }).format(value);
}

// Função para formatação de data
function formatDate(date) {
    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    }).format(new Date(date));
}

// Função para mostrar notificação toast
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type}`;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 9999;
        max-width: 300px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    `;
    toast.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-triangle' : 'info-circle'}"></i>
        ${message}
    `;
    
    document.body.appendChild(toast);
    
    // Remover após 4 segundos
    setTimeout(() => {
        toast.style.transition = 'all 0.3s ease';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(100%)';
        
        setTimeout(() => {
            toast.remove();
        }, 300);
    }, 4000);
}

// Função para validar CPF
function validarCPF(cpf) {
    cpf = cpf.replace(/[^\d]/g, '');
    
    if (cpf.length !== 11) return false;
    
    // Verificar se todos os dígitos são iguais
    if (/^(\d)\1{10}$/.test(cpf)) return false;
    
    // Validar dígitos verificadores
    let soma = 0;
    for (let i = 0; i < 9; i++) {
        soma += parseInt(cpf.charAt(i)) * (10 - i);
    }
    let resto = 11 - (soma % 11);
    let dv1 = resto < 2 ? 0 : resto;
    
    if (parseInt(cpf.charAt(9)) !== dv1) return false;
    
    soma = 0;
    for (let i = 0; i < 10; i++) {
        soma += parseInt(cpf.charAt(i)) * (11 - i);
    }
    resto = 11 - (soma % 11);
    let dv2 = resto < 2 ? 0 : resto;
    
    return parseInt(cpf.charAt(10)) === dv2;
}

// Função para aplicar máscara de CPF
function aplicarMascaraCPF(input) {
    input.addEventListener('input', function() {
        let value = this.value.replace(/\D/g, '');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d)/, '$1.$2');
        value = value.replace(/(\d{3})(\d{1,2})$/, '$1-$2');
        this.value = value;
        
        // Validar CPF se estiver completo
        if (value.length === 14) {
            if (validarCPF(value)) {
                this.style.borderColor = '#2ed573';
            } else {
                this.style.borderColor = '#ff4757';
            }
        } else {
            this.style.borderColor = '#e1e5e9';
        }
    });
}

// Aplicar máscaras automaticamente
document.addEventListener('DOMContentLoaded', function() {
    // Máscara para campos de CPF
    const cpfInputs = document.querySelectorAll('input[name*="cpf"], input[id*="cpf"]');
    cpfInputs.forEach(aplicarMascaraCPF);
    
    // Máscara para campos de valor monetário
    const moneyInputs = document.querySelectorAll('input[name*="valor"], input[id*="valor"]');
    moneyInputs.forEach(input => {
        input.addEventListener('input', function() {
            let value = this.value.replace(/\D/g, '');
            value = (value / 100).toFixed(2);
            this.value = value;
        });
    });
});

// Função para debug (apenas em desenvolvimento)
function debug(message, data = null) {
    if (window.location.hostname === 'localhost' || window.location.hostname.includes('test')) {
        console.log('[DEBUG]', message, data);
    }
}

// Exportar funções globais
window.VexionSystem = {
    showToast,
    formatMoney,
    formatDate,
    validarCPF,
    aplicarMascaraCPF,
    debug
};

