import { useEffect, useRef, useState } from 'react'

type FlipDigitProps = {
  digit: string
}

/** Flip-style digit with a timeout fallback when CSS animation does not finish (common on mobile). */
export function FlipDigit({ digit }: FlipDigitProps) {
  const [current, setCurrent] = useState(digit)
  const [previous, setPrevious] = useState(digit)
  const [flipping, setFlipping] = useState(false)
  const finishTimer = useRef<ReturnType<typeof setTimeout> | null>(null)

  const finishFlip = () => {
    if (finishTimer.current) {
      clearTimeout(finishTimer.current)
      finishTimer.current = null
    }
    setCurrent(digit)
    setFlipping(false)
  }

  useEffect(() => {
    if (digit === current) return
    setPrevious(current)
    setFlipping(true)
    if (finishTimer.current) clearTimeout(finishTimer.current)
    finishTimer.current = setTimeout(finishFlip, 750)
    return () => {
      if (finishTimer.current) clearTimeout(finishTimer.current)
    }
  }, [digit, current])

  return (
    <div className="count__digit" aria-hidden="true">
      <div className="count__digit-scene">
        <div className="count__digit-half count__digit-half--bottom">
          <span className="count__digit-num">{flipping ? previous : current}</span>
        </div>
        <div className="count__digit-half count__digit-half--top count__digit-half--static">
          <span className="count__digit-num">{flipping ? digit : current}</span>
        </div>
        {flipping ? (
          <div
            className="count__digit-half count__digit-half--top count__digit-flap"
            onAnimationEnd={finishFlip}
          >
            <span className="count__digit-num">{previous}</span>
          </div>
        ) : null}
      </div>
    </div>
  )
}