<script>
    // Toggle mobile menu
    function toggleMobileMenu() {
        document.getElementById('mobile-menu').classList.toggle('hidden');
    }

    // Initialize tooltips inex hide
    /*$(document).ready(function(){
        $('[data-toggle="tooltip"]').tooltip();
    });*/



    // Toast notifications
    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `fixed right-4 top-4 px-4 py-2 rounded-md shadow-md text-white ${
            type === 'success' ? 'bg-green-500' : 
            type === 'error' ? 'bg-red-500' : 
            type === 'warning' ? 'bg-yellow-500' : 'bg-blue-500'
        }`;
        toast.textContent = message;
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.remove();
        }, 3000);
    }

    // Show any flash messages
    @if(session('success'))
        showToast("{{ session('success') }}", 'success');
    @endif
    @if(session('error'))
        showToast("{{ session('error') }}", 'error');
    @endif

    // Confirm before delete
    document.addEventListener('submit', function(e) {
        if (e.target.classList.contains('confirm-submit')) {
            e.preventDefault();
            if (confirm('Are you sure you want to delete this item?')) {
                e.target.submit();
            }
        }
    });
</script>

@stack('page-scripts')