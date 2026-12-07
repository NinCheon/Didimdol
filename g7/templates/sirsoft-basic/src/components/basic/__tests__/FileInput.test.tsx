import { describe, it, expect, vi } from 'vitest';
import { render, fireEvent } from '@testing-library/react';
import { FileInput } from '../FileInput';

describe('FileInput 컴포넌트 (sirsoft-basic)', () => {
  // ========================================
  // 레이아웃 편집기 passthrough
  // ========================================
  // 편집 모드에서 basic 컴포넌트에 주입되는 data-editor-* / id 는 시각적 루트(<div>)에
  // 부착되어야 한다. 숨겨진 <input class="hidden"> (0×0) 에 부착되면 캔버스에서 선택 불가.
  describe('편집기 passthrough (data-editor-* / id → 시각적 루트 <div>)', () => {
    it('data-editor-* 표식이 숨겨진 input 이 아닌 루트 div 에 부착된다', () => {
      const { container } = render(
        <FileInput
          data-editor-name="FileInput"
          data-editor-path="1.children.0"
          id="fi-root-id"
        />
      );

      const root = container.querySelector('[data-editor-name="FileInput"]') as HTMLElement;
      expect(root).toBeTruthy();
      expect(root.tagName.toLowerCase()).toBe('div');
      expect(root.getAttribute('data-editor-path')).toBe('1.children.0');
      expect(root.getAttribute('id')).toBe('fi-root-id');
      expect(root.querySelector('button')).toBeTruthy();
    });

    it('숨겨진 file input 에는 편집 표식이 없다', () => {
      const { container } = render(
        <FileInput data-editor-name="FileInput" data-editor-path="2.children.1" id="fi-id" />
      );
      const hiddenInput = container.querySelector('input[type="file"]') as HTMLElement;
      expect(hiddenInput).toBeTruthy();
      expect(hiddenInput.getAttribute('data-editor-name')).toBeNull();
      expect(hiddenInput.getAttribute('data-editor-path')).toBeNull();
      expect(hiddenInput.getAttribute('id')).toBeNull();
    });

    it('기능 prop(name 등)은 file input 에 그대로 전달된다', () => {
      const { container } = render(
        <FileInput name="upload_field" data-editor-name="FileInput" />
      );
      const hiddenInput = container.querySelector('input[type="file"]') as HTMLInputElement;
      expect(hiddenInput.getAttribute('name')).toBe('upload_field');
    });
  });

  // ========================================
  // 변경 이벤트 형태
  // ========================================
  // 엔진은 raw 값을 액션으로 넘기지 않는다(ActionDispatcher: raw value fallback 없음).
  // 파일 객체를 그대로 넘기면 레이아웃의 $event.target.value 가 비어 선택한 파일이 조용히 사라진다.
  describe('onChange 는 { target: { value, name } } 형태로 알린다', () => {
    it('파일을 고르면 파일과 이름을 target 에 담는다', () => {
      const onChange = vi.fn();
      const { container } = render(<FileInput onChange={onChange} />);
      const file = new File(['%PDF-1.4'], 'portfolio.pdf', { type: 'application/pdf' });
      fireEvent.change(container.querySelector('input[type="file"]') as HTMLInputElement, { target: { files: [file] } });
      expect(onChange).toHaveBeenCalledWith({ target: { value: file, name: 'portfolio.pdf' } });
    });

    it('크기 한도를 넘으면 알리지 않고 오류만 낸다', () => {
      const onChange = vi.fn();
      const onError = vi.fn();
      const { container } = render(<FileInput onChange={onChange} onError={onError} maxSize={0.000001} />);
      const file = new File(['%PDF-1.4 big'], 'big.pdf', { type: 'application/pdf' });
      fireEvent.change(container.querySelector('input[type="file"]') as HTMLInputElement, { target: { files: [file] } });
      expect(onChange).not.toHaveBeenCalled();
      expect(onError).toHaveBeenCalled();
    });
  });
});
