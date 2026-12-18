@extends('adminlte.layout')

@section('content')
<section class="content-header">
  <div class="container-fluid">
    <div class="row mb-2">
      <div class="col-sm-6">
        <h1>Sales Input</h1>
      </div>
    </div>
  </div>
</section>

<section class="content">
  <div class="container-fluid">
    <div class="card card-outline card-primary">
      <div class="card-header">
        <h3 class="card-title">
          <i class="fas fa-plus mr-2"></i>New Sales Entry
        </h3>
        <div class="card-tools">
          <a href="{{ url('salary_maintenance') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-arrow-left mr-1"></i>Back
          </a>
          <a class="btn btn-sm btn-primary" id="btn_save">
            <i class="fas fa-save mr-1"></i>Save
          </a>
        </div>
      </div>
      <form id="salaryForm" method="post">
        <div class="card-body">
          <div class="form-group">
            <label for="date">Date</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
              </div>
              @if(!empty($get_data))
                <input type="date"
                     id="date"
                     name="date"
                     class="form-control"
                     value="{{ $get_data[0]->date->format('Y-m-d') ?? '' }}"
                     onchange="checkExistingDate(this.value)">
              @else
                <input type="date"
                     id="date"
                     name="date"
                     class="form-control"
                     value=""
                     onchange="checkExistingDate(this.value)">
                <small id="dateError" class="text-danger"></small>
              @endif
            </div>
          </div>

          <div class="form-group">
            <label for="amount">Amount</label>
            <div class="input-group">
              <div class="input-group-prepend">
                <span class="input-group-text"><i class="fas fa-dollar-sign"></i></span>
              </div>
              <input type="text"
                   id="amount"
                   name="amount"
                   placeholder="0.00"
                   class="form-control"
                   {{!empty($get_data[0]->total) && $get_data[0]->total != 0 ? 'disabled' : '' }}/>
              <div class="input-group-append">
                <span class="input-group-text">.00</span>
              </div>
            </div>
          </div>
        </div>

        <div class="card-footer">
          <button type="submit" class="btn btn-primary" id="submit"
          {{!empty($get_data[0]->total) && $get_data[0]->total != 0 ? 'disabled' : '' }}>
            <i class="far fa-dot-circle mr-1"></i>Submit
          </button>
        </div>
      </form>
    </div>

    <div class="row">
      <div class="col-lg-4">
        <div class="card card-outline card-info">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-calculator mr-2"></i>Totals (Today)
            </h3>
          </div>
          <div class="card-body p-0">
            <table class="table table-striped mb-0">
              <tbody>
                <tr>
                  <td>Total Sales</td>
                  <td class="text-right">
                    <div><span id="totalAmount"></span></div>
                    <small class="text-muted" id="totalAmountPhp"></small>
                  </td>
                </tr>
                <tr>
                  <td>Net Sales</td>
                  <td class="text-right">
                    <div><span id="agency"></span></div>
                    <small class="text-muted" id="agencyPhp"></small>
                  </td>
                </tr>
                <tr>
                  <td>Commission</td>
                  <td class="text-right">
                    <div><span id="commission"></span></div>
                    <small class="text-muted" id="commissionPhp"></small>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <div class="col-lg-8">
        <div class="card card-outline card-secondary">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-list mr-2"></i>Sales Entries
            </h3>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-striped mb-0">
                <thead>
                  <tr>
                    <th>ID</th>
                    <th>Date</th>
                    <th class="text-right">Amount</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody class="show_data"></tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>
@push('scripts')
<script>
let total_day_sale = {{ $get_data[0]->total ?? 0 }};
let salary_date_id = "{{ Crypt::encryptString(isset($get_data[0]->id)) ?? 0 }}";
let isSubmitting = false;
const segments = window.location.pathname.split('/');

// Find the index of 'id' and get the next segment
const idIndex = segments.indexOf('id');
const id = idIndex !== -1 ? segments[idIndex + 1] : null;

function checkExistingDate(selectedDate) {
    // Use selectedDate parameter, not this.value (this changes context)
    if (!selectedDate) {
        localStorage.removeItem('selectedDate');
    } else {
        localStorage.setItem('selectedDate', selectedDate);
    }

    const dateInput = document.getElementById('date');
    const btnSave = document.getElementById('btn_save');
    const btnSubmit = document.getElementById('submit');
    const amount = document.getElementById('amount');

    if (!selectedDate) {
        btnSave.classList.add('disabled');
        btnSave.style.pointerEvents = 'none';
        btnSave.style.opacity = '0.6';
        return;
    }
    updateTotals(0,0,0)
    fetch(`/salary_maintenance/check-date?date=${selectedDate}`)
        .then(response => response.json())
        .then(data => {
            const dateError = document.getElementById('dateError');
            if (data.exists) {
                history.pushState({}, '', `/salary_maintenance/id/${data.record.encrypted_id}`);
                total_day_sale = data.record.total;
                salary_date_id = data.record.encrypted_id;

                // Disable if total is already saved (> 0)
                if(data.record.total > 0) {
                    btnSave.classList.add('disabled');
                    btnSave.style.pointerEvents = 'none';
                    btnSave.style.opacity = '0.6';
                    btnSubmit.classList.add('disabled');
                    btnSubmit.style.pointerEvents = 'none';
                    btnSubmit.style.opacity = '0.6';
                    btnSubmit.setAttribute('disabled', true);
                    amount.setAttribute('disabled', true);
                } else {
                    // Enable if total is 0 (not saved yet)
                    btnSave.classList.remove('disabled');
                    btnSave.style.pointerEvents = 'auto';
                    btnSave.style.opacity = '1';
                    btnSubmit.classList.remove('disabled');
                    btnSubmit.style.pointerEvents = 'auto';
                    btnSubmit.style.opacity = '1';
                    btnSubmit.removeAttribute('disabled');
                    amount.removeAttribute('disabled');
                }
                loadTableData();
            } else {
                // No existing record, set total_day_sale to 0
                total_day_sale = 0;
                history.pushState({}, '', `/salary_maintenance/add`);
                btnSave.classList.remove('disabled');
                btnSave.style.pointerEvents = 'auto';
                btnSave.style.opacity = '1';
                btnSubmit.classList.remove('disabled');
                btnSubmit.style.pointerEvents = 'auto';
                btnSubmit.style.opacity = '1';
                btnSubmit.removeAttribute('disabled');
                amount.removeAttribute('disabled');
                loadTableData();
            }
        })
        .catch(error => console.error('Error checking date:', error));
}

document.addEventListener('DOMContentLoaded', () => {
  const tbody = document.querySelector('.show_data');
    const dateInput = document.getElementById('date');

    // If date is already set (when viewing existing record), check it
    if (dateInput.value) {
        checkExistingDate(dateInput.value);
    } else {
        // Otherwise, just load the table data
        loadTableData();
    }
    // add amount
    const amountInput = document.getElementById('amount');
    const date = document.getElementById('date');
    const form = document.getElementById('salaryForm');
    amountInput.addEventListener('input', (e) => {
        // Replace anything that's not a digit or dot (for decimals)
        e.target.value = e.target.value.replace(/[^0-9.]/g, '');
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault(); // Prevent actual form submission
        const btnSubmit = document.querySelector('#submit');

        // Clear all previous errors
        const errorMessages = form.querySelectorAll('.error-msg');
        errorMessages.forEach(el => el.remove());

        const inputs = form.querySelectorAll('input');
        let isValid = true;

        inputs.forEach(input => {
          const wrapper = input.closest('.form-group') || input.parentElement;

            // Remove previous error messages and invalid styles
            input.classList.remove('is-invalid');
            const oldError = wrapper.parentElement.querySelector('.error-msg');
            if (oldError) oldError.remove();

            const value = input.value.trim();
            const fieldName = input.name.charAt(0).toUpperCase() + input.name.slice(1);

            // 🚫 Check for empty or zero values
            if (!value || parseFloat(value) === 0) {
                isValid = false;
                input.classList.add('is-invalid');

                const errorText = !value
                    ? `${fieldName} is required.`
                    : `${fieldName} cannot be 0.`;

                wrapper.insertAdjacentHTML(
                    'afterend',
                    `<div class="error-msg text-danger" style="margin-top: 5px; font-size: 0.9em;">${errorText}</div>`
                );
            }
        });

        if (isValid) {
          // You can submit via AJAX or proceed with form submission
            if (isSubmitting) return; // ⛔ prevent double click
            isSubmitting = true;
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
            submit();
          //console.log('All fields valid. Submitting...');
          // form.submit(); // Uncomment to submit normally
        }
    });

    //MODAL
    if (!tbody) {
      return;
    }

    tbody.addEventListener('click', function (e) {
      // === EDIT BUTTON ===
      if (e.target.classList.contains('edit-btn')) {
        const id = e.target.dataset.id;
        const amount = e.target.dataset.amount;

        Swal.fire({
          title: 'Edit Amount',
          input: 'number',
          inputLabel: 'Enter new amount',
          inputValue: amount,
          inputAttributes: {
            min: 0,
            step: 0.01
          },
          showCancelButton: true,
          confirmButtonText: 'Update',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#3085d6',
          cancelButtonColor: '#d33',
          preConfirm: (newAmount) => {
            if (!newAmount) {
              Swal.showValidationMessage('Amount is required');
              return false;
            }
            return fetch(`/salary_maintenance/update/${id}`, {
              method: 'PUT',
              headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
              },
              body: JSON.stringify({ amount: newAmount })
            })
            .then(response => response.json())
            .catch(() => {
              Swal.showValidationMessage('Update failed, try again.');
            });
          }
        }).then(result => {
          if (result.isConfirmed) {
            Swal.fire({
              icon: 'success',
              title: 'Updated!',
              text: 'Amount updated successfully.',
              timer: 1500,
              showConfirmButton: false
            });
            loadTableData();
          }
        });
      }

      // === DELETE BUTTON ===
      if (e.target.classList.contains('delete-btn')) {
        const id = e.target.dataset.id;

        Swal.fire({
          title: 'Are you sure?',
          text: 'This record will be permanently deleted!',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Yes, delete it!',
          cancelButtonText: 'Cancel',
          confirmButtonColor: '#d33',
          cancelButtonColor: '#3085d6'
        }).then(result => {
          if (result.isConfirmed) {
            fetch(`/salary_maintenance/delete/${id}`, {
              method: 'DELETE',
              headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
              }
            })
            .then(res => res.json())
            .then(data => {
              Swal.fire({
                icon: 'success',
                title: 'Deleted!',
                text: data.message || 'Record deleted successfully.',
                timer: 1500,
                showConfirmButton: false
              });
              loadTableData();
            })
            .catch(err => {
              Swal.fire('Error', 'Delete failed.', 'error');
              console.error(err);
            });
          }
        });
      }
    });
});

async function submit() {
    const amountInput = document.getElementById('amount');
    const dateInput = document.getElementById('date');
    const form = document.getElementById('salaryForm');
    const btnSubmit = document.querySelector('#submit');

    const amount = amountInput.value.trim();
    const date = dateInput.value.trim();
    const segments = window.location.pathname.split('/');

    // Find the index of 'id' and get the next segment
    const idIndex = segments.indexOf('id');
    const id = idIndex !== -1 ? segments[idIndex + 1] : null;
    try {
        const res = await fetch('/salary_maintenance/insert_data', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                amount: amount,
                date_wage: date
            })
        });

        const result = await res.json();
        if (res.ok) {
            //alert('Data submitted successfully!');
            const currentDate = dateInput.value; // store selected date
            amountInput.value = '';               // only clear amount field
            loadTableData();                      // reload data for same date
            dateInput.value = currentDate;        // restore selected date
            if(id == null){
                history.pushState({}, '', `/salary_maintenance/id/${result.encrypted_id}`);
                salary_date_id = result.encrypted_id;
            }
        }else {
            // Handle validation errors or other errors
            let errorMsg = result.message || 'Unknown error';
            if (result.errors) {
                const errorDetails = Object.entries(result.errors)
                    .map(([field, messages]) => `${field}: ${messages.join(', ')}`)
                    .join('\n');
                errorMsg = `Validation errors:\n${errorDetails}`;
            }
            alert('Error: ' + errorMsg);
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Something went wrong: ' + error.message);
    } finally {
        // ✅ Re-enable button after response
        isSubmitting = false;
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = '<i class="far fa-dot-circle"></i> Submit';
    }
}


async function loadTableData() {
  const dateInput = document.getElementById('date');
  const date = dateInput.value.trim();

  // If no date is selected, clear the table
  if (!date) {
    const tbody = document.querySelector('.show_data');
    tbody.innerHTML = '<tr><td colspan="4" class="text-center">Please select a date</td></tr>';
    return;
  }

  setLoadingState(true);

  try {
    const res = await fetch('/salary_maintenance/get_list',{
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
        },
        body: JSON.stringify({
            date: date
        })
    });

    if (!res.ok) {
      const errorText = await res.text();
      console.error('Response error:', res.status, errorText);
      try {
        const errorJson = JSON.parse(errorText);
        throw new Error(`Error: ${JSON.stringify(errorJson)}`);
      } catch {
        throw new Error(`Network error: ${res.status}`);
      }
    }

    const data = await res.json();

    data.sort((a, b) => new Date(b.updated_date ?? b.created_date) - new Date(a.updated_date ?? a.created_date));

    const tbody = document.querySelector('.show_data');
    tbody.innerHTML = '';

    if (data.length === 0) {
      tbody.innerHTML = '<tr><td colspan="4" class="text-center">No data found</td></tr>';
      return;
    }
    var count = 1;

    data.forEach(row => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${count}</td>
        <td>${row.updated_date ?? row.created_date}</td>
        <td class="text-end">$${parseFloat(row.amount).toFixed(2)}</td>
        <td>
        ${total_day_sale == 0
            ? `<button class="btn btn-sm btn-primary edit-btn" data-id="${row.id}" data-amount="${row.amount}">Edit</button>
               <button class="btn btn-sm btn-danger delete-btn" data-id="${row.id}">Delete</button>`
            : ''  // hide buttons if total is already saved
        }
        </td>
      `;
      tbody.appendChild(tr);
      count++;
    });

    // Sum up total amount
    const totalAmount = data.reduce((sum, item) => sum + (parseFloat(item.amount) || 0), 0);

    // 20% deduction: 80% remaining
    const remainingAfterEight = totalAmount * 0.8;

    // 2% commission on remaining
    const twoPercent = remainingAfterEight * 0.02;

    // If you want 8% itself
    const eightPercent = totalAmount - remainingAfterEight;

    updateTotals(totalAmount, remainingAfterEight, twoPercent);
  } catch (error) {
    console.error('Error loading table:', error);
    document.querySelector('.show_data').innerHTML = '<tr><td colspan="4" class="text-danger text-center">Failed to load data: ' + error.message + '</td></tr>';
  } finally {
    setLoadingState(false);
  }
}

let usdToPhpRate = null;
let lastTotals = { total: 0, remaining: 0, commission: 0 };

async function loadUsdToPhpRate() {
  try {
    const res = await fetch('https://open.er-api.com/v6/latest/USD');
    const data = await res.json();
    const rate = Number(data?.rates?.PHP);
    usdToPhpRate = Number.isFinite(rate) ? rate : 57;
  } catch {
    usdToPhpRate = 57;
  }

  updateTotals(lastTotals.total, lastTotals.remaining, lastTotals.commission);
}

function formatMoney(value) {
  const number = Number(value || 0);
  return number.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function updateTotals(total, remainingAfterEight, twoPct) {
  lastTotals = { total, remaining: remainingAfterEight, commission: twoPct };
  // You can show this anywhere on the page, e.g., in elements with IDs:
  document.getElementById('totalAmount').textContent = `$${formatMoney(total)}`;
  document.getElementById('agency').textContent = `$${formatMoney(remainingAfterEight)}`;
  document.getElementById('commission').textContent = `$${formatMoney(twoPct)}`;

  const totalPhpEl = document.getElementById('totalAmountPhp');
  const agencyPhpEl = document.getElementById('agencyPhp');
  const commissionPhpEl = document.getElementById('commissionPhp');

  if (Number.isFinite(usdToPhpRate)) {
    totalPhpEl.textContent = `₱${formatMoney(total * usdToPhpRate)}`;
    agencyPhpEl.textContent = `₱${formatMoney(remainingAfterEight * usdToPhpRate)}`;
    commissionPhpEl.textContent = `₱${formatMoney(twoPct * usdToPhpRate)}`;
  } else {
    totalPhpEl.textContent = '';
    agencyPhpEl.textContent = '';
    commissionPhpEl.textContent = '';
  }
}

function setLoadingState(isLoading) {
  const tbody = document.querySelector('.show_data');
  if (isLoading) {
    tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted"><i class="fas fa-spinner fa-spin"></i> Loading...</td></tr>';
    document.getElementById('totalAmount').textContent = 'Loading...';
    document.getElementById('agency').textContent = 'Loading...';
    document.getElementById('commission').textContent = 'Loading...';
    document.getElementById('totalAmountPhp').textContent = '';
    document.getElementById('agencyPhp').textContent = '';
    document.getElementById('commissionPhp').textContent = '';
  }
}

loadUsdToPhpRate();

document.getElementById('btn_save').addEventListener('click', function (e) {
    e.preventDefault(); // prevent accidental navigation
    // Find the index of 'id' and get the next segment
    const btnSave = document.getElementById('btn_save');
    const btnSubmit = document.getElementById('submit');
    const segments = window.location.pathname.split('/');
    const idIndex = segments.indexOf('id');
    const id = idIndex !== -1 ? segments[idIndex + 1] : null;
    //console.log(id !== null ? id : salary_date_id)

    // Get the total amount element
    const totalAmountEl = document.getElementById('totalAmount');
    // Parse the number from the text
    let totalSales = 0;
    if (totalAmountEl) {
        const text = totalAmountEl.textContent || totalAmountEl.innerText;
        const match = text.match(/[\d,.]+/); // Extract number
        if (match) {
            totalSales = parseFloat(match[0].replace(/,/g, ''));
        }
    }
    Swal.fire({
        title: "Are you sure?",
        text: "Do you want to save this record? Once you save it, you cannot edit this record.",
        icon: "question",
        showCancelButton: true,
        confirmButtonColor: "#3085d6",   // blue
        cancelButtonColor: "#d33",       // red
        confirmButtonText: "Yes, save it!",
        cancelButtonText: "Cancel"
    }).then((result) => {
        if (result.isConfirmed) {
            // ✅ Perform your save logic here
            // Example: submit a form or call your API
            Swal.fire({
                title: "Saved!",
                text: "Your record has been successfully saved.",
                icon: "success",
                timer: 2000,
                showConfirmButton: false
            });

            // Example (submit form):
            // document.getElementById('saveForm').submit();

            // Or with fetch/AJAX:
            //console.log('salesid: '+salary_date_id)
            // console.log(`userid: {{Auth::user()->id}}`)
            fetch('/salary_maintenance/save_date_total_sale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({ id: id !== null ? id : salary_date_id, total: totalSales})
            }).then(res => res.json())
              .then(data => {
                Swal.fire('Saved!', 'Record added successfully!', 'success');
                // Hide Edit and Delete buttons after saving
                const editBtns = document.querySelectorAll('.edit-btn');
                const deleteBtns = document.querySelectorAll('.delete-btn');
                editBtns.forEach(btn => btn.style.display = 'none');
                deleteBtns.forEach(btn => btn.style.display = 'none');
                // Update total_day_sale to reflect saved state
                total_day_sale = totalSales;
            });
            btnSave.classList.add('disabled');
            btnSave.style.pointerEvents = 'none';
            btnSave.style.opacity = '0.6';
            btnSubmit.classList.add('disabled');
            btnSubmit.style.pointerEvents = 'none';
            btnSubmit.style.opacity = '0.6';
            amount.setAttribute('disabled', true);
        }
    });
});
</script>
@endpush

@endsection
