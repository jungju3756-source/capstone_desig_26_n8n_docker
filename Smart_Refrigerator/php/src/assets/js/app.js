// 대시보드 빠른 재료 추가 폼
const quickForm = document.getElementById('quick-add-form');
if (quickForm) {
    quickForm.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn    = quickForm.querySelector('button[type="submit"]');
        const result = document.getElementById('add-result');

        const payload = {
            name:        document.getElementById('ingredient-name').value.trim(),
            quantity:    document.getElementById('ingredient-qty').value.trim(),
            expiry_date: document.getElementById('ingredient-expiry').value,
            category:    document.getElementById('ingredient-category').value,
        };

        btn.disabled    = true;
        btn.textContent = '추가 중...';
        result.textContent = '';

        try {
            const res  = await fetch('api/add_ingredient.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload),
            });
            const data = await res.json();
            if (data.success) {
                result.innerHTML = '<span style="color:#276749">✅ 추가 완료! 레시피가 업데이트되고 있습니다.</span>';
                quickForm.reset();
                setTimeout(() => location.reload(), 2000);
            } else {
                result.innerHTML = '<span style="color:#c53030">오류: ' + (data.error || '실패') + '</span>';
            }
        } catch {
            result.innerHTML = '<span style="color:#c53030">네트워크 오류</span>';
        } finally {
            btn.disabled    = false;
            btn.textContent = '추가 + 레시피 업데이트';
        }
    });
}
