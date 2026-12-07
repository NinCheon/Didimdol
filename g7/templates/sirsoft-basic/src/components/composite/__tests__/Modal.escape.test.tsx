// @vitest-environment jsdom
/**
 * Modal — ESC 로 닫을 때 키보드 이벤트를 onClose 에 넘긴다
 *
 * 배경: 엔진이 모달에 붙이는 onClose 는 이벤트를 읽는 액션 핸들러다. 인자 없이 부르면
 *   ESC 로 닫을 때마다 "Cannot read properties of undefined (reading 'type')" 오류가 났다.
 */
import { describe, it, expect, vi } from 'vitest';
import { render, fireEvent } from '@testing-library/react';
import { Modal } from '../Modal';

describe('Modal ESC 닫기', () => {
  it('ESC 를 누르면 키보드 이벤트와 함께 onClose 를 부른다', () => {
    const onClose = vi.fn();
    render(<Modal isOpen onClose={onClose} title="t"><div>본문</div></Modal>);
    fireEvent.keyDown(document, { key: 'Escape' });
    expect(onClose).toHaveBeenCalledTimes(1);
    const arg = onClose.mock.calls[0][0];
    expect(arg).toBeDefined();
    expect(arg.type).toBe('keydown');
    expect(arg.key).toBe('Escape');
  });

  it('closeOnEscape=false 면 부르지 않는다', () => {
    const onClose = vi.fn();
    render(<Modal isOpen onClose={onClose} closeOnEscape={false} title="t"><div>본문</div></Modal>);
    fireEvent.keyDown(document, { key: 'Escape' });
    expect(onClose).not.toHaveBeenCalled();
  });
});
