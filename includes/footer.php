    </main>
    <footer class="footer">
        <p><?php echo e(getSetting('footer_text', '© 2025 TaskMaster. All rights reserved.')); ?></p>
    </footer>
    <script>
        // Toggle todo completion
        function toggleTodo(id, completed) {
            fetch('<?php echo APP_URL; ?>/api/todos.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                body: JSON.stringify({action: 'toggle', id: id, completed: completed})
            }).then(r => r.json()).then(d => {
                if(d.success) location.reload();
            });
        }

        // Delete confirmation
        function confirmDelete(message) {
            return confirm(message || 'Are you sure you want to delete this?');
        }

        // Modal functions
        function openModal(modalId) {
            document.getElementById(modalId).classList.add('active');
        }

        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('active');
        }

        // Close modal on outside click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    modal.classList.remove('active');
                }
            });
        });
    </script>
</body>
</html>
