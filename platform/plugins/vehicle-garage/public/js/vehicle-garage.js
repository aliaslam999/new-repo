(function() {
    'use strict';

    let currentStep = 1;
    let selectedVehicleId = null;
    const apiBase = '/api/vehicle';

    // Initialize on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadMakes();
        setupEventListeners();
    });

    function setupEventListeners() {
        const makeSelect = document.getElementById('vehicle-make');
        const modelSelect = document.getElementById('vehicle-model');
        const generationSelect = document.getElementById('vehicle-generation');
        const trimSelect = document.getElementById('vehicle-trim');
        const engineSelect = document.getElementById('vehicle-engine');

        if (makeSelect) {
            makeSelect.addEventListener('change', function() {
                if (this.value) {
                    loadModels(this.value);
                    showStep(2);
                }
            });
        }

        if (modelSelect) {
            modelSelect.addEventListener('change', function() {
                if (this.value) {
                    loadGenerations();
                    showStep(3);
                }
            });
        }

        if (generationSelect) {
            generationSelect.addEventListener('change', function() {
                loadTrims();
                showStep(4);
            });
        }

        if (trimSelect) {
            trimSelect.addEventListener('change', function() {
                loadEngines();
                showStep(5);
            });
        }

        if (engineSelect) {
            engineSelect.addEventListener('change', function() {
                loadVehicles();
                showStep(6);
            });
        }
    }

    function loadMakes() {
        fetch(`${apiBase}/makes`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('vehicle-make');
                if (select) {
                    select.innerHTML = '<option value="">{{ __('Select Make') }}</option>';
                    data.forEach(make => {
                        const option = document.createElement('option');
                        option.value = make;
                        option.textContent = make;
                        select.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Error loading makes:', error));
    }

    function loadModels(make) {
        fetch(`${apiBase}/models?make=${encodeURIComponent(make)}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('vehicle-model');
                if (select) {
                    select.innerHTML = '<option value="">{{ __('Select Model') }}</option>';
                    data.forEach(model => {
                        const option = document.createElement('option');
                        option.value = model;
                        option.textContent = model;
                        select.appendChild(option);
                    });
                }
            })
            .catch(error => console.error('Error loading models:', error));
    }

    function loadGenerations() {
        const make = document.getElementById('vehicle-make').value;
        const model = document.getElementById('vehicle-model').value;
        
        fetch(`${apiBase}/generations?make=${encodeURIComponent(make)}&model=${encodeURIComponent(model)}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('vehicle-generation');
                if (select) {
                    select.innerHTML = '<option value="">{{ __('Select Generation') }}</option>';
                    if (data.length > 0) {
                        data.forEach(generation => {
                            const option = document.createElement('option');
                            option.value = generation;
                            option.textContent = generation;
                            select.appendChild(option);
                        });
                    } else {
                        // Skip to next step if no generations
                        loadTrims();
                        showStep(4);
                    }
                }
            })
            .catch(error => console.error('Error loading generations:', error));
    }

    function loadTrims() {
        const make = document.getElementById('vehicle-make').value;
        const model = document.getElementById('vehicle-model').value;
        const generation = document.getElementById('vehicle-generation').value;
        
        const params = new URLSearchParams({
            make: make,
            model: model
        });
        if (generation) {
            params.append('generation', generation);
        }
        
        fetch(`${apiBase}/trims?${params}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('vehicle-trim');
                if (select) {
                    select.innerHTML = '<option value="">{{ __('Select Trim') }}</option>';
                    if (data.length > 0) {
                        data.forEach(trim => {
                            const option = document.createElement('option');
                            option.value = trim;
                            option.textContent = trim;
                            select.appendChild(option);
                        });
                    } else {
                        // Skip to next step if no trims
                        loadEngines();
                        showStep(5);
                    }
                }
            })
            .catch(error => console.error('Error loading trims:', error));
    }

    function loadEngines() {
        const make = document.getElementById('vehicle-make').value;
        const model = document.getElementById('vehicle-model').value;
        const generation = document.getElementById('vehicle-generation').value;
        const trim = document.getElementById('vehicle-trim').value;
        
        const params = new URLSearchParams({
            make: make,
            model: model
        });
        if (generation) {
            params.append('generation', generation);
        }
        if (trim) {
            params.append('trim', trim);
        }
        
        fetch(`${apiBase}/engines?${params}`)
            .then(response => response.json())
            .then(data => {
                const select = document.getElementById('vehicle-engine');
                if (select) {
                    select.innerHTML = '<option value="">{{ __('Select Engine') }}</option>';
                    if (data.length > 0) {
                        data.forEach(engine => {
                            const option = document.createElement('option');
                            option.value = engine;
                            option.textContent = engine;
                            select.appendChild(option);
                        });
                    } else {
                        // Skip to vehicle selection if no engines
                        loadVehicles();
                        showStep(6);
                    }
                }
            })
            .catch(error => console.error('Error loading engines:', error));
    }

    function loadVehicles() {
        const make = document.getElementById('vehicle-make').value;
        const model = document.getElementById('vehicle-model').value;
        const generation = document.getElementById('vehicle-generation').value;
        const trim = document.getElementById('vehicle-trim').value;
        const engine = document.getElementById('vehicle-engine').value;
        
        const params = new URLSearchParams({
            make: make,
            model: model
        });
        if (generation) params.append('generation', generation);
        if (trim) params.append('trim', trim);
        if (engine) params.append('engine', engine);
        
        const resultsDiv = document.getElementById('vehicle-results');
        if (resultsDiv) {
            resultsDiv.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"><span class="visually-hidden">{{ __('Loading...') }}</span></div></div>';
        }
        
        fetch(`${apiBase}/vehicles?${params}`)
            .then(response => response.json())
            .then(data => {
                const resultsDiv = document.getElementById('vehicle-results');
                if (resultsDiv) {
                    if (data.length > 0) {
                        resultsDiv.innerHTML = '';
                        data.forEach(vehicle => {
                            const div = document.createElement('div');
                            div.className = 'vehicle-item';
                            div.innerHTML = `
                                <input type="radio" name="selected-vehicle" value="${vehicle.id}" id="vehicle-${vehicle.id}">
                                <label for="vehicle-${vehicle.id}">
                                    <strong>${vehicle.display_name}</strong>
                                    ${vehicle.year_from || vehicle.year_to ? `(${vehicle.year_from || ''}-${vehicle.year_to || ''})` : ''}
                                </label>
                            `;
                            div.addEventListener('click', function() {
                                document.querySelector(`#vehicle-${vehicle.id}`).checked = true;
                                selectedVehicleId = vehicle.id;
                                document.querySelector('.btn-select').style.display = 'inline-block';
                            });
                            resultsDiv.appendChild(div);
                        });
                    } else {
                        resultsDiv.innerHTML = '<div class="alert alert-warning">{{ __('No vehicles found.') }}</div>';
                    }
                }
            })
            .catch(error => {
                console.error('Error loading vehicles:', error);
                const resultsDiv = document.getElementById('vehicle-results');
                if (resultsDiv) {
                    resultsDiv.innerHTML = '<div class="alert alert-danger">{{ __('Error loading vehicles.') }}</div>';
                }
            });
    }

    function showStep(step) {
        // Hide all steps
        document.querySelectorAll('.step').forEach(s => {
            s.style.display = 'none';
            s.classList.remove('active');
        });
        
        // Show current step
        const currentStepEl = document.querySelector(`.step-${step}`);
        if (currentStepEl) {
            currentStepEl.style.display = 'block';
            currentStepEl.classList.add('active');
        }
        
        currentStep = step;
        updateButtons();
    }

    function updateButtons() {
        const btnPrev = document.querySelector('.btn-prev');
        const btnNext = document.querySelector('.btn-next');
        const btnSelect = document.querySelector('.btn-select');
        
        if (btnPrev) {
            btnPrev.style.display = currentStep > 1 ? 'inline-block' : 'none';
        }
        
        if (btnNext) {
            btnNext.style.display = currentStep < 6 ? 'inline-block' : 'none';
        }
        
        if (btnSelect) {
            btnSelect.style.display = currentStep === 6 ? 'inline-block' : 'none';
        }
    }

    function prevStep() {
        if (currentStep > 1) {
            showStep(currentStep - 1);
        }
    }

    function nextStep() {
        if (currentStep < 6) {
            // Auto-advance based on current step
            const make = document.getElementById('vehicle-make').value;
            const model = document.getElementById('vehicle-model').value;
            const generation = document.getElementById('vehicle-generation').value;
            const trim = document.getElementById('vehicle-trim').value;
            const engine = document.getElementById('vehicle-engine').value;
            
            if (currentStep === 1 && make) {
                showStep(2);
            } else if (currentStep === 2 && model) {
                showStep(3);
            } else if (currentStep === 3) {
                showStep(4);
            } else if (currentStep === 4) {
                showStep(5);
            } else if (currentStep === 5) {
                showStep(6);
            }
        }
    }

    function selectVehicle() {
        const selected = document.querySelector('input[name="selected-vehicle"]:checked');
        if (!selected) {
            alert('{{ __('Please select a vehicle.') }}');
            return;
        }
        
        const vehicleId = selected.value;
        
        fetch(`${apiBase}/select`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            },
            body: JSON.stringify({ vehicle_id: parseInt(vehicleId) })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Close modal
                const modal = bootstrap.Modal.getInstance(document.getElementById('vehicleSelectorModal'));
                if (modal) {
                    modal.hide();
                }
                
                // Reload page to update product listings
                window.location.reload();
            }
        })
        .catch(error => {
            console.error('Error selecting vehicle:', error);
            alert('{{ __('Error selecting vehicle. Please try again.') }}');
        });
    }

    function clearSelectedVehicle() {
        if (!confirm('{{ __('Are you sure you want to remove your selected vehicle?') }}')) {
            return;
        }
        
        fetch(`${apiBase}/clear`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            }
        })
        .catch(error => {
            console.error('Error clearing vehicle:', error);
            alert('{{ __('Error clearing vehicle. Please try again.') }}');
        });
    }

    // Global functions
    window.openVehicleSelector = function() {
        const modal = new bootstrap.Modal(document.getElementById('vehicleSelectorModal'));
        modal.show();
        // Reset form
        currentStep = 1;
        showStep(1);
        document.getElementById('vehicle-make').value = '';
        document.getElementById('vehicle-model').value = '';
        document.getElementById('vehicle-generation').value = '';
        document.getElementById('vehicle-trim').value = '';
        document.getElementById('vehicle-engine').value = '';
        selectedVehicleId = null;
    };

    window.clearSelectedVehicle = clearSelectedVehicle;
    window.prevStep = prevStep;
    window.nextStep = nextStep;
    window.selectVehicle = selectVehicle;
})();

