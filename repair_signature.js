document.querySelectorAll("[data-signature-pad]").forEach(function (container) {
  const canvas = container.querySelector("canvas");
  const input = container.querySelector('input[type="hidden"]');
  const clearButton = container.querySelector("[data-signature-clear]");
  const context = canvas.getContext("2d");
  let drawing = false;
  let hasInk = false;

  function sizeCanvas() {
    const ratio = Math.max(window.devicePixelRatio || 1, 1);
    const width = canvas.clientWidth;
    const height = canvas.clientHeight;
    const saved = hasInk ? canvas.toDataURL("image/png") : input.value;
    canvas.width = Math.round(width * ratio);
    canvas.height = Math.round(height * ratio);
    context.setTransform(ratio, 0, 0, ratio, 0, 0);
    context.lineWidth = 2.2;
    context.lineCap = "round";
    context.lineJoin = "round";
    context.strokeStyle = "#111827";
    context.clearRect(0, 0, width, height);
    if (saved) drawSavedSignature(saved);
  }

  function drawSavedSignature(source) {
    const image = new Image();
    image.onload = function () {
      context.clearRect(0, 0, canvas.clientWidth, canvas.clientHeight);
      context.drawImage(image, 0, 0, canvas.clientWidth, canvas.clientHeight);
      hasInk = true;
    };
    image.src = source;
  }

  function point(event) {
    const rect = canvas.getBoundingClientRect();
    return { x: event.clientX - rect.left, y: event.clientY - rect.top };
  }

  canvas.addEventListener("pointerdown", function (event) {
    drawing = true;
    hasInk = true;
    canvas.setPointerCapture(event.pointerId);
    const position = point(event);
    context.beginPath();
    context.moveTo(position.x, position.y);
  });

  canvas.addEventListener("pointermove", function (event) {
    if (!drawing) return;
    const position = point(event);
    context.lineTo(position.x, position.y);
    context.stroke();
  });

  function stopDrawing(event) {
    if (!drawing) return;
    drawing = false;
    if (event.pointerId !== undefined && canvas.hasPointerCapture(event.pointerId)) {
      canvas.releasePointerCapture(event.pointerId);
    }
  }

  canvas.addEventListener("pointerup", stopDrawing);
  canvas.addEventListener("pointercancel", stopDrawing);
  canvas.addEventListener("pointerleave", stopDrawing);

  clearButton.addEventListener("click", function () {
    context.clearRect(0, 0, canvas.clientWidth, canvas.clientHeight);
    input.value = "";
    hasInk = false;
  });

  container.closest("form").addEventListener("submit", function (event) {
    if (!hasInk) {
      event.preventDefault();
      alert("Please write the customer signature.");
      canvas.focus();
      return;
    }
    input.value = canvas.toDataURL("image/png");
  });

  window.addEventListener("resize", sizeCanvas);
  sizeCanvas();
});
