// District data mapping
const districtsData = {
    'Dar es Salaam': ['Kinondoni', 'Ilala', 'Temeke', 'Ubungo', 'Kigamboni'],
    'Mbeya': ['Mbeya Urban', 'Mbozi', 'Kyela', 'Rungwe'],
    'Arusha': ['Arusha Urban', 'Meru', 'Karatu', 'Monduli'],
    'Mwanza': ['Nyamagana', 'Ilemela', 'Sengerema'],
    'Morogoro': ['Morogoro Urban', 'Kilosa', 'Mvomero']
};

// Wait for DOM to be ready before attaching event listeners
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePriceCalculator);
} else {
    initializePriceCalculator();
}

function initializePriceCalculator() {
    const regionSelect = document.getElementById('region');
    const calculateBtn = document.getElementById('calculateBtn');
    
    if (regionSelect) {
        // Update districts based on selected region
        regionSelect.addEventListener('change', function() {
            const region = this.value;
            const districtSelect = document.getElementById('district');
            
            if (!region || !districtsData[region]) {
                districtSelect.disabled = true;
                districtSelect.innerHTML = '<option value="">-- Chagua District --</option>';
                return;
            }
            
            districtSelect.disabled = false;
            districtSelect.innerHTML = '<option value="">-- Chagua District --</option>';
            
            districtsData[region].forEach(district => {
                const option = document.createElement('option');
                option.value = district;
                option.textContent = district;
                districtSelect.appendChild(option);
            });
        });
    }
    
    if (calculateBtn) {
        // Calculate price
        calculateBtn.addEventListener('click', async function() {
            const cropId = document.getElementById('crop').value;
            const district = document.getElementById('district').value;
            const weight = parseFloat(document.getElementById('weight').value);
            
            // Validation
            if (!cropId) {
                alert('Tafadhali chagua mahindi');
                return;
            }
            
            if (!district) {
                alert('Tafadhali chagua kanda na wilaya');
                return;
            }
            
            if (!weight || weight <= 0) {
                alert('Tafadhali ingiza uzani sahihi');
                return;
            }
            
            // Show loading
            const btn = this;
            const originalText = btn.textContent;
            btn.textContent = '⏳ Inahesabu...';
            btn.disabled = true;
            
            try {
                const response = await fetch(`api/get_prices.php?crop_id=${cropId}&district=${encodeURIComponent(district)}`);
                const data = await response.json();
                
                if (data.success) {
                    const pricePerKg = parseFloat(data.data.price_per_kg);
                    const pricePerBag = data.data.price_per_bag || (pricePerKg * 100);
                    const totalPrice = weight * pricePerKg;
                    
                    // Update result display
                    const pricePerKgEl = document.getElementById('pricePerKg');
                    const pricePerBagEl = document.getElementById('pricePerBag');
                    const weightDisplayEl = document.getElementById('weightDisplay');
                    const totalPriceEl = document.getElementById('totalPrice');
                    
                    if (pricePerKgEl) pricePerKgEl.textContent = pricePerKg.toLocaleString('sw-TZ');
                    if (pricePerBagEl) pricePerBagEl.textContent = pricePerBag.toLocaleString('sw-TZ');
                    if (weightDisplayEl) weightDisplayEl.textContent = weight.toLocaleString('sw-TZ');
                    if (totalPriceEl) totalPriceEl.textContent = totalPrice.toLocaleString('sw-TZ');
                    
                    // Show result with animation
                    const resultDiv = document.getElementById('result');
                    if (resultDiv) {
                        resultDiv.style.display = 'block';
                        resultDiv.scrollIntoView({ behavior: 'smooth' });
                        
                        // Add celebration effect
                        resultDiv.style.animation = 'none';
                        setTimeout(() => {
                            resultDiv.style.animation = 'slideIn 0.5s ease';
                        }, 10);
                    }
                } else {
                    alert(data.message || 'Hakuna data ya bei kwa mahindi na mahali haya');
                }
            } catch (error) {
                console.error('Error:', error);
                alert('Kosa la mtandao. Tafadhali jaribu tena.');
            } finally {
                btn.textContent = originalText;
                btn.disabled = false;
            }
        });
    }
}

// Export functions for HTML onclick handlers
window.openPriceCalculator = function() {
    const modal = document.getElementById('priceCalculatorModal');
    if (modal) {
        modal.style.display = 'flex';
        // Reset form
        document.getElementById('crop').value = '';
        document.getElementById('region').value = '';
        document.getElementById('district').value = '';
        document.getElementById('district').disabled = true;
        document.getElementById('weight').value = '';
        const result = document.getElementById('result');
        if (result) result.style.display = 'none';
    }
};

window.closePriceModal = function() {
    const modal = document.getElementById('priceCalculatorModal');
    if (modal) {
        modal.style.display = 'none';
    }

};
