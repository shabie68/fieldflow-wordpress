document.addEventListener('DOMContentLoaded', function () {
    const customerSelect = document.getElementById('customer_id');
    const addressSelect = document.getElementById('customer_address_id');

    if (!customerSelect || !addressSelect) {
        return;
    }

    const addressesByCustomer = window.fieldFlowBookingAddresses || {};

    function updateAddresses() {
        const customerId = customerSelect.value;

        addressSelect.innerHTML = '';

        if (!customerId) {
            addressSelect.disabled = true;
            addressSelect.add(new Option('Select a customer first', ''));
            return;
        }

        const addresses = addressesByCustomer[customerId] || [];

        if (addresses.length === 0) {
            addressSelect.disabled = true;
            addressSelect.add(new Option('No addresses available', ''));
            return;
        }

        addressSelect.disabled = false;
        addressSelect.add(new Option('Select Address', ''));

        addresses.forEach(function (address) {
            const parts = [
                address.label,
                address.address_line_1,
                address.city
            ].filter(Boolean);

            addressSelect.add(
                new Option(parts.join(' - '), address.id)
            );
        });
    }

    customerSelect.addEventListener('change', updateAddresses);

    updateAddresses();
});
