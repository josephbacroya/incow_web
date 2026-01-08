// assets/js/profile.js
class ProfileManager {
    constructor() {
        this.initEventListeners();
        this.initTabs();
        this.setupToastAutoDismiss();
    }

    initEventListeners() {
        // Market listing modal
        const listingModal = new bootstrap.Modal(document.getElementById('marketListingModal'));
        
        document.querySelectorAll('.btn-list-market').forEach(btn => {
            btn.addEventListener('click', () => {
                const cattleId = btn.getAttribute('data-cattle-id');
                const cattleName = btn.getAttribute('data-cattle-name');
                
                document.getElementById('modal_cattle_id').value = cattleId;
                document.getElementById('modal_cattle_name').value = cattleName;
                
                listingModal.show();
            });
        });

        // Dynamic price requirement
        const listingTypeSelect = document.querySelector('[name="listing_type"]');
        const priceInput = document.querySelector('[name="price"]');
        
        if (listingTypeSelect && priceInput) {
            listingTypeSelect.addEventListener('change', function() {
                if (this.value === 'For Sale') {
                    priceInput.required = true;
                    priceInput.disabled = false;
                    priceInput.placeholder = "Enter price";
                } else if (this.value === 'For Trade') {
                    priceInput.required = false;
                    priceInput.disabled = true;
                    priceInput.value = '';
                    priceInput.placeholder = "Not required for trades";
                }
            });
        }
    }

    initTabs() {
        // Add animation to tab changes
        const tabTriggers = document.querySelectorAll('button[data-bs-toggle="tab"]');
        tabTriggers.forEach(trigger => {
            trigger.addEventListener('shown.bs.tab', () => {
                const target = document.querySelector(trigger.getAttribute('data-bs-target'));
                if (target) {
                    target.classList.add('animate__animated', 'animate__fadeIn');
                    setTimeout(() => {
                        target.classList.remove('animate__animated', 'animate__fadeIn');
                    }, 500);
                }
            });
        });
    }

    setupToastAutoDismiss() {
        setTimeout(() => {
            document.querySelectorAll('.toast').forEach(toast => {
                const toastInstance = bootstrap.Toast.getInstance(toast);
                if (toastInstance) {
                    toastInstance.hide();
                }
            });
        }, 5000);
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    new ProfileManager();
});