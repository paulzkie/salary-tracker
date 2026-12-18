import React, { useState, useEffect } from 'react'
import { bannedWordService } from '../../services'

export const BannedWordsList = () => {
  const [words, setWords] = useState([])
  const [loading, setLoading] = useState(true)
  const [error, setError] = useState(null)
  const [newWord, setNewWord] = useState('')
  const [adding, setAdding] = useState(false)
  const [isCheckerOpen, setIsCheckerOpen] = useState(false)
  const [textToCheck, setTextToCheck] = useState('')
  const [conversationInput, setConversationInput] = useState('')
  const [aiReply, setAiReply] = useState('')
  const [aiError, setAiError] = useState(null)
  const [isGeneratingReply, setIsGeneratingReply] = useState(false)
  const [aiRequestStatus, setAiRequestStatus] = useState('idle')
  const [copySuccess, setCopySuccess] = useState(false)

  const delay = (ms) => new Promise((resolve) => window.setTimeout(resolve, ms))

  const buildHighlightedSegments = (text, bannedWords) => {
    const normalizedWords = bannedWords
      .map((item) => item.word?.trim())
      .filter(Boolean)
      .sort((left, right) => right.length - left.length)

    if (!text || normalizedWords.length === 0) {
      return [{ text, isMatch: false }]
    }

    const escapedWords = normalizedWords.map((word) => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'))
    const matcher = new RegExp(escapedWords.join('|'), 'gi')
    const isWordCharacter = (character) => /[A-Za-z0-9_]/.test(character ?? '')
    const segments = []
    const matchedWords = []
    let lastIndex = 0
    let match

    while ((match = matcher.exec(text)) !== null) {
      const matchText = match[0]
      const start = match.index
      const end = start + matchText.length
      const previousCharacter = text[start - 1]
      const nextCharacter = text[end]
      const hasWordBoundary = !isWordCharacter(previousCharacter) && !isWordCharacter(nextCharacter)

      if (!hasWordBoundary) {
        continue
      }

      if (start > lastIndex) {
        segments.push({ text: text.slice(lastIndex, start), isMatch: false })
      }

      segments.push({ text: matchText, isMatch: true })
      matchedWords.push(matchText.toLowerCase())
      lastIndex = end
    }

    if (lastIndex < text.length) {
      segments.push({ text: text.slice(lastIndex), isMatch: false })
    }

    if (segments.length === 0) {
      segments.push({ text, isMatch: false })
    }

    return {
      segments,
      matchedWords: Array.from(new Set(matchedWords)),
    }
  }

  const highlightResult = buildHighlightedSegments(textToCheck, words)
  const highlightedSegments = Array.isArray(highlightResult) ? highlightResult : highlightResult.segments
  const matchedWords = Array.isArray(highlightResult) ? [] : highlightResult.matchedWords
  const aiHighlightResult = buildHighlightedSegments(aiReply, words)
  const aiHighlightedSegments = Array.isArray(aiHighlightResult) ? aiHighlightResult : aiHighlightResult.segments
  const aiMatchedWords = Array.isArray(aiHighlightResult) ? [] : aiHighlightResult.matchedWords

  const formatDate = (value) => {
    if (!value) return '—'
    const date = new Date(value)
    if (Number.isNaN(date.getTime())) return '—'
    return date.toLocaleDateString()
  }

  useEffect(() => {
    fetchBannedWords()
  }, [])

  const fetchBannedWords = async () => {
    try {
      setLoading(true)
      const response = await bannedWordService.fetchBannedWords()
      setWords(response.data.data || response.data)
      setError(null)
    } catch (err) {
      setError(err.message)
      console.error('Error fetching banned words:', err)
    } finally {
      setLoading(false)
    }
  }

  const handleAddWord = async (e) => {
    e.preventDefault()
    if (!newWord.trim()) return

    try {
      setAdding(true)
      await bannedWordService.addBannedWord(newWord)
      setNewWord('')
      await fetchBannedWords()
    } catch (err) {
      setError(err.message)
    } finally {
      setAdding(false)
    }
  }

  const handleDelete = async (id) => {
    if (window.confirm('Are you sure you want to delete this word?')) {
      try {
        await bannedWordService.deleteBannedWord(id)
        setWords(words.filter(w => w.id !== id))
      } catch (err) {
        setError(err.message)
      }
    }
  }

  const handleGenerateReply = async () => {
    if (!conversationInput.trim()) {
      setAiError('Paste a conversation first.')
      return
    }

    try {
      setIsGeneratingReply(true)
      setAiRequestStatus('queued')
      setAiError(null)
      setCopySuccess(false)
      setAiReply('')
      const response = await bannedWordService.generateAiReply(conversationInput)
      const requestId = response.data.request_id

      if (!requestId) {
        throw new Error('The AI reply request did not return a request id.')
      }

      setConversationInput('')

      for (let attempt = 0; attempt < 40; attempt += 1) {
        const statusResponse = await bannedWordService.getAiReplyStatus(requestId)
        const payload = statusResponse.data

        if (payload.status === 'queued' || payload.status === 'processing') {
          setAiRequestStatus(payload.status)
          await delay(1500)
          continue
        }

        if (payload.status === 'success') {
          setAiRequestStatus('success')
          setAiReply(payload.reply || '')
          return
        }

        throw new Error(payload.message || 'Unable to generate an AI reply.')
      }

      throw new Error('The AI reply is taking longer than expected. Please try again in a moment.')
    } catch (err) {
      setAiRequestStatus('failed')
      setAiReply('')
      if (err.response?.status === 429) {
        setAiError('Too many AI requests. Please wait a minute and try again.')
      } else {
        setAiError(err.response?.data?.message || err.message || 'Unable to generate an AI reply.')
      }
    } finally {
      setIsGeneratingReply(false)
    }
  }

  const closeCheckerModal = () => {
    setIsCheckerOpen(false)
    setTextToCheck('')
    setConversationInput('')
    setAiReply('')
    setAiError(null)
    setAiRequestStatus('idle')
    setIsGeneratingReply(false)
    setCopySuccess(false)
  }

  const handleConversationKeyDown = async (event) => {
    if (event.key !== 'Enter' || event.shiftKey) {
      return
    }

    event.preventDefault()

    if (!isGeneratingReply) {
      await handleGenerateReply()
    }
  }

  const handleCopyReply = async () => {
    if (!aiReply.trim()) {
      return
    }

    try {
      await navigator.clipboard.writeText(aiReply)
      setCopySuccess(true)
      window.setTimeout(() => setCopySuccess(false), 2000)
    } catch (err) {
      setAiError('Unable to copy the AI reply.')
    }
  }

  if (loading) {
    return (
      <div className="content">
        <div className="container-fluid">
          <div className="d-flex justify-content-center align-items-center" style={{ minHeight: 200 }}>
            <div className="spinner-border text-primary" role="status" aria-label="Loading"></div>
          </div>
        </div>
      </div>
    )
  }

  return (
    <div className="content">
      <div className="container-fluid">
        {error && (
          <div className="alert alert-danger" role="alert">
            {error}
          </div>
        )}

        <div className="card">
          <div className="card-header">
            <div className="d-flex justify-content-between align-items-center">
              <h3 className="card-title mb-0">
                <i className="fas fa-ban mr-2"></i>Manage Banned Words
              </h3>
              <button
                type="button"
                className="btn btn-outline-secondary btn-sm"
                onClick={() => setIsCheckerOpen(true)}
              >
                <i className="fas fa-search mr-1"></i>Check Text
              </button>
            </div>
          </div>
          <div className="card-body">
            <form onSubmit={handleAddWord}>
              <div className="form-row align-items-center">
                <div className="col-sm-8 my-1">
                  <input
                    type="text"
                    value={newWord}
                    onChange={(e) => setNewWord(e.target.value)}
                    placeholder="Enter a word to ban..."
                    className="form-control"
                  />
                </div>
                <div className="col-sm-4 my-1 text-right">
                  <button type="submit" disabled={adding} className="btn btn-primary">
                    {adding ? 'Adding...' : 'Add Word'}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>

        <div className="card">
          <div className="card-header">
            <h3 className="card-title">
              <i className="fas fa-list mr-2"></i>Banned Words List
            </h3>
          </div>
          <div className="card-body p-0">
            <div className="table-responsive">
              <table className="table table-striped mb-0">
                <thead>
                  <tr>
                    <th>Word</th>
                    <th>Created</th>
                    <th className="text-right">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  {words.length === 0 ? (
                    <tr>
                      <td colSpan={3} className="text-center text-muted py-4">
                        No banned words yet. Add one to get started.
                      </td>
                    </tr>
                  ) : (
                    words.map((word) => (
                      <tr key={word.id}>
                        <td>{word.word}</td>
                        <td>{formatDate(word.created_date ?? word.created_at)}</td>
                        <td className="text-right">
                          <button
                            onClick={() => handleDelete(word.id)}
                            className="btn btn-sm btn-danger"
                          >
                            <i className="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    ))
                  )}
                </tbody>
              </table>
            </div>
          </div>
        </div>

        {isCheckerOpen && (
          <>
            <div
              className="modal fade show d-block"
              tabIndex="-1"
              role="dialog"
              aria-modal="true"
            >
              <div className="modal-dialog modal-xl checker-modal-dialog" role="document">
                <div className="modal-content checker-modal-content border-0 shadow-lg">
                  <div className="modal-header checker-modal-header border-0">
                    <div>
                      <h5 className="modal-title d-flex align-items-center checker-modal-title mb-1">
                        <span className="checker-modal-icon mr-2">
                          <i className="fas fa-highlighter"></i>
                        </span>
                        Check Sentence or Paragraph
                      </h5>
                      <p className="checker-modal-subtitle mb-0">
                        Scan text for banned words and review an AI-generated reply in one place.
                      </p>
                    </div>
                    <button
                      type="button"
                      className="close"
                      aria-label="Close"
                      onClick={closeCheckerModal}
                    >
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                  <div className="modal-body checker-modal-body">
                    <div className="checker-modal-grid">
                      <section className="checker-panel">
                        <div className="checker-panel-header">
                          <div>
                            <h6 className="checker-panel-title mb-1">Text Scanner</h6>
                            <p className="checker-panel-copy mb-0">Paste any sentence or paragraph to preview highlighted banned terms.</p>
                          </div>
                          <span className="checker-panel-badge">{matchedWords.length} matches</span>
                        </div>

                        <div className="form-group mb-3">
                          <label htmlFor="banned-word-checker-input" className="checker-field-label">Text to scan</label>
                          <textarea
                            id="banned-word-checker-input"
                            className="form-control checker-modal-textarea"
                            rows="6"
                            placeholder="Type or paste a sentence or paragraph here..."
                            value={textToCheck}
                            onChange={(e) => setTextToCheck(e.target.value)}
                          />
                        </div>

                        <div className={`checker-status checker-status-${matchedWords.length > 0 ? 'danger' : 'success'} mb-3`} role="alert">
                          {matchedWords.length > 0
                            ? `Detected banned words: ${matchedWords.join(', ')}`
                            : 'No banned words detected in the current text.'}
                        </div>

                        <div className="checker-preview">
                          {textToCheck.trim().length === 0 ? (
                            <span className="checker-preview-placeholder">The highlighted preview will appear here.</span>
                          ) : (
                            highlightedSegments.map((segment, index) => (
                              <span
                                key={`${segment.text}-${index}`}
                                style={segment.isMatch ? { color: '#dc3545', fontWeight: 700 } : undefined}
                              >
                                {segment.text}
                              </span>
                            ))
                          )}
                        </div>
                      </section>

                      <section className="checker-panel checker-panel-ai">
                        <div className="checker-panel-header">
                          <div>
                            <h6 className="checker-panel-title mb-1">AI Reply Generator</h6>
                            <p className="checker-panel-copy mb-0">Paste a conversation, generate a reply, and check whether the reply contains banned words.</p>
                          </div>
                          <span className="checker-panel-badge checker-panel-badge-alt">{aiMatchedWords.length} flagged</span>
                        </div>

                        <div className="form-group mb-3">
                          <label htmlFor="banned-word-conversation-input" className="checker-field-label">Conversation to send to AI</label>
                          <textarea
                            id="banned-word-conversation-input"
                            className="form-control checker-modal-textarea"
                            rows="6"
                            placeholder="Paste a conversation here, then let AI generate a reply..."
                            value={conversationInput}
                            onChange={(e) => setConversationInput(e.target.value)}
                            onKeyDown={handleConversationKeyDown}
                          />
                        </div>

                        <div className="checker-actions-row mb-3">
                          <span className="checker-actions-hint">Uses OpenRouter first, then falls back to OpenAI if needed.</span>
                          <button
                            type="button"
                            className="btn btn-primary checker-generate-button"
                            onClick={handleGenerateReply}
                            disabled={isGeneratingReply}
                          >
                            <i className={`fas ${isGeneratingReply ? 'fa-spinner fa-spin' : 'fa-wand-magic-sparkles'} mr-2`}></i>
                            {isGeneratingReply ? 'Generating...' : 'Generate AI Reply'}
                          </button>
                        </div>

                        {aiError && (
                          <div className="alert alert-danger" role="alert">
                            {aiError}
                          </div>
                        )}

                        <div className={`checker-status checker-status-${aiMatchedWords.length > 0 ? 'danger' : 'info'} mb-3`} role="alert">
                          {aiRequestStatus === 'queued' || aiRequestStatus === 'processing'
                            ? 'The AI reply is being generated in the background.'
                            : aiReply.trim().length === 0
                            ? 'The AI reply will appear below once generated.'
                            : aiMatchedWords.length > 0
                              ? `AI reply contains banned words: ${aiMatchedWords.join(', ')}`
                              : 'AI reply does not contain banned words.'}
                        </div>

                        <div className="d-flex justify-content-between align-items-center mb-2">
                          <span className="checker-actions-hint">Press Enter to generate. Use Shift+Enter for a new line.</span>
                          <button
                            type="button"
                            className="btn btn-outline-secondary btn-sm"
                            onClick={handleCopyReply}
                            disabled={!aiReply.trim()}
                          >
                            <i className={`fas ${copySuccess ? 'fa-check' : 'fa-copy'} mr-2`}></i>
                            {copySuccess ? 'Copied' : 'Copy Reply'}
                          </button>
                        </div>

                        <div className="checker-preview checker-preview-ai">
                          {aiReply.trim().length === 0 ? (
                            <span className="checker-preview-placeholder">AI reply preview will appear here.</span>
                          ) : (
                            aiHighlightedSegments.map((segment, index) => (
                              <span
                                key={`${segment.text}-${index}-ai`}
                                style={segment.isMatch ? { color: '#dc3545', fontWeight: 700 } : undefined}
                              >
                                {segment.text}
                              </span>
                            ))
                          )}
                        </div>
                      </section>
                    </div>
                  </div>
                  <div className="modal-footer checker-modal-footer border-0">
                    <button type="button" className="btn btn-secondary" onClick={closeCheckerModal}>
                      Close
                    </button>
                  </div>
                </div>
              </div>
            </div>
            <div className="modal-backdrop fade show"></div>
          </>
        )}
      </div>
    </div>
  )
}
