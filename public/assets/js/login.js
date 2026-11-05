const loginForm = document.getElementById('loginForm');
const loginBtn = document.getElementById('loginBtn');
const errorMessage = document.getElementById('errorMessage');

// Efectos de entrada diferidos
document.addEventListener('DOMContentLoaded', function() {
  // Animar elementos del formulario
  const formGroups = document.querySelectorAll('.form-group');
  formGroups.forEach((group, index) => {
    group.style.opacity = '0';
    group.style.transform = 'translateY(20px)';
    setTimeout(() => {
      group.style.transition = 'all 0.5s ease';
      group.style.opacity = '1';
      group.style.transform = 'translateY(0)';
    }, 500 + (index * 150));
  });

  // Animar botón de login
  setTimeout(() => {
    loginBtn.style.opacity = '1';
    loginBtn.style.transform = 'translateY(0)';
  }, 1000);
});

// Inicializar estilos
const formGroups = document.querySelectorAll('.form-group');
formGroups.forEach(group => {
  group.style.opacity = '0';
  group.style.transform = 'translateY(20px)';
});
loginBtn.style.opacity = '0';
loginBtn.style.transform = 'translateY(20px)';
loginBtn.style.transition = 'all 0.5s ease';

// Manejo del formulario
loginForm.addEventListener('submit', function(e) {
  e.preventDefault();
  
  const usuario = document.getElementById('usuario').value.trim();
  const clave = document.getElementById('clave').value;

  // Ocultar mensaje de error anterior
  errorMessage.style.display = 'none';
  
  // Mostrar estado de carga
  loginBtn.classList.add('loading');
  
  // Enviar datos al servidor usando fetch
  fetch('/vgh_sgi/authenticate', {
    method: 'POST',
    headers: {
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: `usuario=${encodeURIComponent(usuario)}&clave=${encodeURIComponent(clave)}`
  })
  .then(response => response.json())
  .then(data => {
    loginBtn.classList.remove('loading');
    
    if (data.success) {
      // Login exitoso
      loginBtn.innerHTML = `
        <i class="fas fa-check me-2"></i>
        ${data.message}
      `;
      loginBtn.style.background = 'linear-gradient(135deg, #27AE60 0%, #2ECC71 100%)';
      
      // Redirect después de animación
      setTimeout(() => {
        window.location.href = data.redirect;
      }, 1500);
    } else {
      // Login fallido
      errorMessage.textContent = data.message;
      errorMessage.style.display = 'flex';
      
      // Animar campos con error
      document.getElementById('usuario').style.borderColor = '#dc3545';
      document.getElementById('clave').style.borderColor = '#dc3545';
      
      // Resetear colores después de 3 segundos
      setTimeout(() => {
        document.getElementById('usuario').style.borderColor = '#e9ecef';
        document.getElementById('clave').style.borderColor = '#e9ecef';
      }, 3000);
    }
  })
  .catch(error => {
    console.error('Error:', error);
    loginBtn.classList.remove('loading');
    errorMessage.textContent = 'Error de conexión. Intenta nuevamente.';
    errorMessage.style.display = 'flex';
  });
});

// Efectos de focus mejorados
document.querySelectorAll('.form-control').forEach(input => {
  input.addEventListener('focus', function() {
    this.parentElement.parentElement.style.transform = 'scale(1.02)';
    this.parentElement.parentElement.style.transition = 'transform 0.2s ease';
  });
  
  input.addEventListener('blur', function() {
    this.parentElement.parentElement.style.transform = 'scale(1)';
  });
});

// Generador seguro de aleatoriedad
function getSecureRandom() {
  if (window?.crypto?.getRandomValues) {
    const buffer = new Uint32Array(1);
    window.crypto.getRandomValues(buffer);
    return buffer[0] / (0xffffffff + 1);
  }
  return 0.5;
}
// Generar partículas adicionales dinámicamente
function createParticle() {
  const particles = document.querySelector('.floating-particles');
  const icons = ['fas fa-wine-glass-alt', 'fas fa-grape-cluster', 'fas fa-leaf', 'fas fa-wine-bottle'];
  const particle = document.createElement('i');
  
  particle.className = `${icons[Math.floor(getSecureRandom() * icons.length)]} particle wine-glass`;
  particle.style.left = getSecureRandom() * 100 + '%';
  particle.style.animationDelay = '0s';
  particle.style.animationDuration = (15 + getSecureRandom() * 10) + 's';
  particles.appendChild(particle);
  
  setTimeout(() => {
    particle.remove();
  }, 30000);
}

// Crear partículas periódicamente
setInterval(createParticle, 4000);

// Efecto parallax sutil
document.addEventListener('mousemove', function(e) {
  const mouseX = e.clientX / window.innerWidth - 0.5;
  const mouseY = e.clientY / window.innerHeight - 0.5;
  
  document.querySelector('.login-container').style.transform = 
    `perspective(1000px) rotateY(${mouseX * 5}deg) rotateX(${mouseY * 5}deg)`;
});