function togglePassword() {
    const pwInput = document.getElementById('password');
    const toggleText = document.getElementById('pwToggleText');
    if (pwInput.type === 'password') {
        pwInput.type = 'text';
        toggleText.textContent = 'Sembunyikan';
    } else {
        pwInput.type = 'password';
        toggleText.textContent = 'Lihat';
    }
}

function fillDemo(user, pass) {
    document.getElementById('identity').value = user;
    document.getElementById('password').value = pass;
}
