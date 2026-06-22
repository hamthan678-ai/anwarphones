(function () {
  function localDateTime() {
    const now = new Date();
    now.setMinutes(now.getMinutes() - now.getTimezoneOffset());
    return now.toISOString().slice(0, 16);
  }

  function toggleSection(checkbox, section) {
    if (!checkbox || !section) return;
    section.hidden = !checkbox.checked;
    checkbox.addEventListener("change", function () {
      section.hidden = !checkbox.checked;
    });
  }

  function autoDate(checkbox, input) {
    if (!checkbox || !input) return;
    checkbox.addEventListener("change", function () {
      if (checkbox.checked && !input.value) input.value = localDateTime();
    });
  }

  const agentToggle = document.getElementById("agent_enabled");
  const agentPanel = document.getElementById("agentPanel");
  const agentInput = document.getElementById("agent");
  const fixedByInput = document.getElementById("fixed_by");
  const statusInput = document.getElementById("status");
  const submitButton = document.querySelector('button[name="update_action"][value="submit"]');
  toggleSection(agentToggle, agentPanel);
  autoDate(document.getElementById("send_to_agent"), document.getElementById("agent_scheduled_at"));
  autoDate(document.getElementById("agent_received"), document.getElementById("agent_received_at"));

  function syncRepairStatus() {
    if (!statusInput) return;
    if (deviceInStoreToggle && deviceInStoreToggle.checked) {
      statusInput.value = "Store Devices";
    } else if (pendingDeviceToggle && pendingDeviceToggle.checked) {
      statusInput.value = "Pending Device";
    } else if (agentToggle && agentToggle.checked && agentInput && agentInput.value.trim() !== "") {
      statusInput.value = "Agent";
    } else if (fixedByInput && fixedByInput.value.trim() !== "") {
      statusInput.value = "In Progress";
    }
  }

  if (fixedByInput) {
    fixedByInput.addEventListener("input", syncRepairStatus);
    fixedByInput.addEventListener("change", syncRepairStatus);
  }
  if (agentInput) {
    agentInput.addEventListener("input", syncRepairStatus);
    agentInput.addEventListener("change", syncRepairStatus);
  }
  if (agentToggle) {
    agentToggle.addEventListener("change", syncRepairStatus);
  }
  if (submitButton && statusInput) {
    submitButton.addEventListener("click", function () {
      statusInput.value = "Completed";
    });
  }

  const warrantyToggle = document.getElementById("under_warranty");
  const oldInvoiceRow = document.getElementById("oldInvoiceRow");
  toggleSection(warrantyToggle, oldInvoiceRow);

  const pendingDeviceToggle = document.getElementById("pending_device");
  const pendingDevicePanel = document.getElementById("pendingDevicePanel");
  toggleSection(pendingDeviceToggle, pendingDevicePanel);
  autoDate(pendingDeviceToggle, document.getElementById("call_back_at"));
  if (pendingDeviceToggle) {
    pendingDeviceToggle.addEventListener("change", syncRepairStatus);
  }

  const deviceInStoreToggle = document.getElementById("device_in_store");
  const deviceInStoreRow = document.getElementById("deviceInStoreRow");
  toggleSection(deviceInStoreToggle, deviceInStoreRow);
  autoDate(deviceInStoreToggle, document.getElementById("device_in_store_at"));
  if (deviceInStoreToggle) {
    deviceInStoreToggle.addEventListener("change", function () {
      if (deviceInStoreToggle.checked && statusInput) statusInput.value = "Store Devices";
      else syncRepairStatus();
    });
  }

  const partsToggle = document.getElementById("partsToggle");
  const partsPanel = document.getElementById("partsPanel");
  const partsBody = document.getElementById("partsBody");
  const partTemplate = document.getElementById("partRowTemplate");
  const addPartLine = document.getElementById("addPartLine");
  const catalogFocus = document.getElementById("catalogFocus");
  const catalog = Array.isArray(window.repairStockCatalog) ? window.repairStockCatalog : [];
  let nextPartIndex = Number(partsBody && partsBody.dataset.nextIndex || 0);
  const partsColumnToggle = document.getElementById("partsColumnToggle");
  const partsColumnMenu = document.getElementById("partsColumnMenu");
  const partsColumnChoices = Array.from(document.querySelectorAll("[data-parts-column-choice]"));
  const partsColumnReset = document.getElementById("partsColumnReset");
  const partsColumnStorageKey = "anwarphones.repairParts.visibleColumns";
  const allPartsColumns = partsColumnChoices.map(function (choice) { return choice.dataset.partsColumnChoice; });

  function savedPartsColumns() {
    try {
      const saved = JSON.parse(localStorage.getItem(partsColumnStorageKey));
      return Array.isArray(saved) && saved.length
        ? saved.filter(function (column) { return allPartsColumns.includes(column); })
        : allPartsColumns;
    } catch (error) {
      return allPartsColumns;
    }
  }

  function applyPartsColumns(visibleColumns) {
    allPartsColumns.forEach(function (column) {
      const visible = visibleColumns.includes(column);
      document.querySelectorAll('[data-part-column="' + column + '"]').forEach(function (cell) {
        cell.classList.toggle("part-column-hidden", !visible);
      });
      const checkbox = document.querySelector('[data-parts-column-choice="' + column + '"]');
      if (checkbox) checkbox.checked = visible;
    });
  }

  function matchingStock(name) {
    const normalized = String(name || "").trim().toLowerCase();
    return catalog.find(function (item) {
      return String(item.item_name).trim().toLowerCase() === normalized ||
        String(item.sku).trim().toLowerCase() === normalized;
    });
  }

  function calculateRow(row) {
    const quantity = Math.max(0, Number(row.querySelector(".part-quantity").value) || 0);
    const unitPrice = Math.max(0, Number(row.querySelector(".part-price").value) || 0);
    const tax = Math.max(0, Number(row.querySelector(".part-tax").value) || 0);
    const subtotal = quantity * unitPrice;
    const total = subtotal + (subtotal * tax / 100);
    row.querySelector(".part-subtotal").value = subtotal.toFixed(3);
    row.querySelector(".part-total").value = total.toFixed(3);
    calculateSummary();
  }

  function calculateSummary() {
    let untaxed = 0;
    let total = 0;
    document.querySelectorAll("[data-part-row]").forEach(function (row) {
      untaxed += Number(row.querySelector(".part-subtotal").value) || 0;
      total += Number(row.querySelector(".part-total").value) || 0;
    });
    const tax = total - untaxed;
    document.getElementById("partsUntaxed").textContent = untaxed.toFixed(3) + " BHD";
    document.getElementById("partsTaxes").textContent = tax.toFixed(3) + " BHD";
    document.getElementById("partsTotal").textContent = total.toFixed(3) + " BHD";
  }

  function connectRow(row) {
    const product = row.querySelector(".part-product");
    const stockId = row.querySelector(".part-stock-id");
    const price = row.querySelector(".part-price");
    const availability = row.querySelector(".part-availability");

    function updateProduct() {
      const stock = matchingStock(product.value);
      if (stock) {
        stockId.value = stock.id;
        if (!Number(price.value)) price.value = Number(stock.unit_price || 0).toFixed(3);
        availability.textContent = "Available: " + stock.quantity;
        availability.classList.remove("unavailable");
      } else {
        stockId.value = "";
        availability.textContent = product.value.trim() ? "Custom item" : "Select product";
        availability.classList.add("unavailable");
      }
      calculateRow(row);
    }

    product.addEventListener("input", updateProduct);
    row.querySelectorAll(".part-quantity,.part-price,.part-tax").forEach(function (input) {
      input.addEventListener("input", function () { calculateRow(row); });
    });
    row.querySelector(".part-remove").addEventListener("click", function () {
      row.remove();
      calculateSummary();
    });
    updateProduct();
  }

  function addRow() {
    if (!partTemplate || !partsBody) return;
    const html = partTemplate.innerHTML.replaceAll("__INDEX__", String(nextPartIndex++));
    const holder = document.createElement("tbody");
    holder.innerHTML = html.trim();
    const row = holder.firstElementChild;
    partsBody.appendChild(row);
    connectRow(row);
    applyPartsColumns(savedPartsColumns());
    row.querySelector(".part-product").focus();
  }

  if (partsToggle && partsPanel) {
    partsToggle.addEventListener("click", function () {
      partsPanel.hidden = !partsPanel.hidden;
      if (!partsPanel.hidden && !partsBody.querySelector("[data-part-row]")) addRow();
    });
  }
  if (addPartLine) addPartLine.addEventListener("click", addRow);
  if (catalogFocus) {
    catalogFocus.addEventListener("click", function () {
      if (!partsBody.querySelector("[data-part-row]")) addRow();
      const lastProduct = partsBody.querySelector("[data-part-row]:last-child .part-product");
      if (lastProduct) lastProduct.focus();
    });
  }
  document.querySelectorAll("[data-part-row]").forEach(connectRow);
  applyPartsColumns(savedPartsColumns());

  if (partsColumnToggle && partsColumnMenu) {
    partsColumnToggle.addEventListener("click", function (event) {
      event.stopPropagation();
      const open = !partsColumnMenu.classList.contains("open");
      partsColumnMenu.classList.toggle("open", open);
      partsColumnMenu.hidden = !open;
      partsColumnToggle.setAttribute("aria-expanded", open ? "true" : "false");
    });
    partsColumnMenu.addEventListener("click", function (event) { event.stopPropagation(); });
    document.addEventListener("click", function (event) {
      if (!partsColumnMenu.contains(event.target) && event.target !== partsColumnToggle) {
        partsColumnMenu.classList.remove("open");
        partsColumnMenu.hidden = true;
        partsColumnToggle.setAttribute("aria-expanded", "false");
      }
    });
  }
  partsColumnChoices.forEach(function (choice) {
    choice.addEventListener("change", function () {
      let visible = partsColumnChoices.filter(function (item) { return item.checked; })
        .map(function (item) { return item.dataset.partsColumnChoice; });
      if (!visible.length) {
        choice.checked = true;
        visible = [choice.dataset.partsColumnChoice];
      }
      localStorage.setItem(partsColumnStorageKey, JSON.stringify(visible));
      applyPartsColumns(visible);
    });
  });
  if (partsColumnReset) {
    partsColumnReset.addEventListener("click", function () {
      localStorage.removeItem(partsColumnStorageKey);
      applyPartsColumns(allPartsColumns);
    });
  }
  calculateSummary();
})();
