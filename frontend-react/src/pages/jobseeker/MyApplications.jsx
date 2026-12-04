import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { motion } from 'framer-motion'
import {
  AlertTriangle,
  Award,
  Banknote,
  BookOpen,
  Brain,
  Briefcase,
  CalendarDays,
  CheckCircle,
  ChevronDown,
  ChevronUp,
  ClipboardList,
  Clock,
  ExternalLink,
  FileText,
  GraduationCap,
  Loader2,
  MapPin,
  PlayCircle,
  Search,
  Send,
  ShieldAlert,
  ShieldCheck,
  Sparkles,
  Timer,
  TrendingUp,
  Undo2,
  Video,
  X,
  XCircle,
} from 'lucide-react'
import { useNavigate, useSearchParams } from 'react-router-dom'
import toast from 'react-hot-toast'
import DashboardLayout from '../../components/jobseeker/DashboardLayout'
import CompanyLogo from '../../components/CompanyLogo'
import PageContentLoader from '../../components/common/PageContentLoader'
import api from '../../services/api'
import { formatDeadline, formatJobType, formatSalary, formatWorkMode } from '../../utils/jobDetails'

const filters = [
  { key: 'all', label: 'All' },
  { key: 'pending', label: 'Pending' },
  { key: 'screening', label: 'Screening' },
  { key: 'shortlisted', label: 'Shortlisted' },
  { key: 'interview', label: 'Interview' },
  { key: 'offered', label: 'Offered' },
  { key: 'hired', label: 'Hired' },
  { key: 'rejected', label: 'Rejected' },
  { key: 'withdrawn', label: 'Withdrawn' },
]

const withdrawReasons = [
  'Applied by mistake',
  'Accepted another opportunity',
  'Role is not the right fit',
  'Location or timing does not work',
]

const numberValue = (value) => Number(value || 0)

const formatDate = (date) => {
  if (!date) return 'Not available'

  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  })
}

const formatDateTime = (date) => {
  if (!date) return 'Not scheduled'

  return new Date(date).toLocaleString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
  })
}

const interviewModeLabel = (mode) => ({
  online: 'Online interview',
  phone: 'Phone interview',
  onsite: 'On-site interview',
}[mode] || 'Interview')

const statusConfig = (status) => {
  if (status === 'screening') {
    return {
      icon: ClipboardList,
      label: 'Screening',
      className: 'bg-sky-50 text-sky-700 border-sky-200',
      nextStep: 'The company is screening your profile, resume, and quiz details.',
    }
  }

  if (status === 'shortlisted') {
    return {
      icon: CheckCircle,
      label: 'Shortlisted',
      className: 'bg-emerald-50 text-emerald-700 border-emerald-200',
      nextStep: 'Recruiter selected your application. Check notifications or email for the next step.',
    }
  }

  if (status === 'interview') {
    return {
      icon: CalendarDays,
      label: 'Interview',
      className: 'bg-indigo-50 text-indigo-700 border-indigo-200',
      nextStep: 'Your application is in the interview stage. Check interview details and messages.',
    }
  }

  if (status === 'offered') {
    return {
      icon: Award,
      label: 'Offered',
      className: 'bg-violet-50 text-violet-700 border-violet-200',
      nextStep: 'The company has moved you to the offer stage. Watch for follow-up details.',
    }
  }

  if (status === 'hired') {
    return {
      icon: Award,
      label: 'Hired',
      className: 'bg-teal-50 text-teal-700 border-teal-200',
      nextStep: 'Congratulations. The company has marked this application as hired.',
    }
  }

  if (status === 'rejected') {
    return {
      icon: XCircle,
      label: 'Rejected',
      className: 'bg-red-50 text-red-600 border-red-200',
      nextStep: 'Review the missing skills and keep improving your profile before applying again.',
    }
  }

  if (status === 'withdrawn') {
    return {
      icon: Undo2,
      label: 'Withdrawn',
      className: 'bg-gray-50 text-gray-600 border-gray-200',
      nextStep: 'You withdrew this application. You can apply again from the job details page.',
    }
  }

  return {
    icon: Clock,
    label: 'Pending',
    className: 'bg-amber-50 text-amber-700 border-amber-200',
    nextStep: 'Your application is waiting for company review.',
  }
}

const offerSummary = (app) => {
  if (!['offered', 'hired'].includes(app?.status)) {
    return statusConfig(app?.status).nextStep
  }

  const parts = [
    app.offer_title || 'The company has shared an offer update',
    app.offer_compensation ? `Compensation: ${app.offer_compensation}` : '',
    app.offer_start_date ? `Start date: ${formatDate(app.offer_start_date)}` : '',
  ].filter(Boolean)

  return parts.join('. ') + '.'
}

const scoreColor = (score) => {
  const value = numberValue(score)
  if (value === 0) return 'text-gray-400'
  if (value >= 70) return 'text-emerald-600'
  if (value >= 40) return 'text-amber-500'
  return 'text-red-500'
}

const scoreBoxClass = (score) => {
  const value = numberValue(score)
  if (value >= 70) return 'bg-emerald-50 text-emerald-700 border-emerald-100'
  if (value >= 40) return 'bg-amber-50 text-amber-700 border-amber-100'
  if (value > 0) return 'bg-red-50 text-red-600 border-red-100'
  return 'bg-gray-50 text-gray-500 border-gray-100'
}

const ScoreBar = ({ label, value, weight }) => {
  const score = numberValue(value)

  return (
    <div>
      <div className="flex justify-between gap-3 text-xs mb-1">
        <span className="text-gray-500">{label} ({weight})</span>
        <span className={`font-semibold ${scoreColor(score)}`}>{score ? `${score}%` : 'N/A'}</span>
      </div>
      <div className="w-full bg-gray-100 rounded-full h-1.5">
        <div
          className="h-1.5 rounded-full bg-gradient-to-r from-indigo-500 to-purple-600 transition-all duration-500"
          style={{ width: `${score}%` }}
        />
      </div>
    </div>
  )
}

const TimelineStep = ({ active, done, label, detail, icon: Icon }) => (
  <div className="flex gap-3">
    <div className={`w-8 h-8 rounded-full border flex items-center justify-center flex-shrink-0 ${done
      ? 'bg-emerald-50 border-emerald-200 text-emerald-600'
      : active
        ? 'bg-indigo-50 border-indigo-200 text-indigo-600'
        : 'bg-gray-50 border-gray-200 text-gray-400'
      }`}>
      <Icon className="w-4 h-4" />
    </div>
    <div>
      <p className={`text-sm font-semibold ${done || active ? 'text-gray-900' : 'text-gray-400'}`}>{label}</p>
      <p className="text-xs text-gray-500 mt-0.5">{detail}</p>
    </div>
  </div>
)

const getEffectiveSkillGaps = (app, job) => {
  const existingGaps = (Array.isArray(app?.skill_gaps) && app.skill_gaps.length > 0)
    ? app.skill_gaps
    : (Array.isArray(app?.skillGaps) && app.skillGaps.length > 0 ? app.skillGaps : null)

  if (existingGaps) {
    return existingGaps
  }

  const rawSkills = job?.required_skills || ''
  let requiredList = rawSkills.split(',').map(s => s.trim()).filter(Boolean)
  if (requiredList.length === 0) {
    requiredList = ['Role-Specific Competencies', 'Technical Communication', 'Problem Solving', 'Workflow Organization']
  }

  const candidateSkills = (app?.job_seeker?.skills || '')
    .toLowerCase()
    .split(',')
    .map(s => s.trim())
    .filter(Boolean)

  let missing = requiredList.filter(req => !candidateSkills.some(cs => cs.includes(req.toLowerCase()) || req.toLowerCase().includes(cs)))
  if (missing.length === 0) {
    missing = requiredList.slice(0, 4)
  }

  const platforms = ['Coursera', 'YouTube Video', 'freeCodeCamp']

  return missing.slice(0, 6).map((skill, idx) => {
    const platform = platforms[idx % platforms.length]
    let url = ''
    if (platform === 'YouTube Video') {
      url = `https://www.youtube.com/results?search_query=${encodeURIComponent(skill + ' full tutorial course')}`
    } else if (platform === 'freeCodeCamp') {
      url = `https://www.freecodecamp.org/news/search/?query=${encodeURIComponent(skill)}`
    } else {
      url = `https://www.coursera.org/search?query=${encodeURIComponent(skill + ' specialization')}`
    }

    return {
      id: `fallback-${app?.id || 'app'}-${idx}`,
      missing_skill: skill,
      course_title: `Mastering ${skill}: Practical Hands-on Guide`,
      course_platform: platform,
      course_url: url,
      recommendation: `Targeted learning path to satisfy ${job?.title || 'job'} requirements and strengthen your resume.`,
    }
  })
}

const MyApplications = () => {
  const navigate = useNavigate()
  const [searchParams] = useSearchParams()
  const targetApplicationId = searchParams.get('application')
  const highlightedApplicationId = Number(targetApplicationId || 0)
  const [applications, setApplications] = useState([])
  const [loading, setLoading] = useState(true)
  const [expanded, setExpanded] = useState(highlightedApplicationId || null)
  const [activeFilter, setActiveFilter] = useState('all')
  const [search, setSearch] = useState('')
  const [quizModal, setQuizModal] = useState({
    open: false,
    application: null,
    questions: [],
    answers: {},
    loading: false,
    submitting: false,
    timeLimitSeconds: 600,
    remainingSeconds: 600,
    tabSwitches: 0,
    maxTabSwitches: 1,
    warningMessage: '',
  })
  const quizStateRef = useRef(quizModal)
  quizStateRef.current = quizModal
  const autoSubmitTriggeredRef = useRef(false)
  const lastViolationAtRef = useRef(0)
  const ignoreBlurRef = useRef(false)
  const proctorArmedAtRef = useRef(0)
  const [withdrawModal, setWithdrawModal] = useState({
    open: false,
    application: null,
    reason: '',
    loading: false,
  })
  const [videoModal, setVideoModal] = useState({
    open: false,
    title: '',
    skill: '',
    videoId: '',
    url: '',
  })

  const openVideoModal = (title, skill, url) => {
    const regExp = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|&v=)([^#&?]*).*/
    const match = (url || '').match(regExp)
    const videoId = match && match[2].length === 11 ? match[2] : null

    if (videoId) {
      setVideoModal({
        open: true,
        title: title || 'Course Tutorial',
        skill: skill || '',
        videoId,
        url,
      })
    } else if (url) {
      window.open(url, '_blank', 'noopener,noreferrer')
    }
  }

  const closeVideoModal = () => {
    setVideoModal({
      open: false,
      title: '',
      skill: '',
      videoId: '',
      url: '',
    })
  }

  useEffect(() => {
    let active = true

    const fetchApplications = async () => {
      try {
        const res = await api.get('/my-applications')
        if (active) setApplications(res.data || [])
      } catch {
        if (active) toast.error('Failed to load applications')
      } finally {
        if (active) setLoading(false)
      }
    }

    fetchApplications()

    return () => {
      active = false
    }
  }, [])

  useEffect(() => {
    if (loading || !highlightedApplicationId) return undefined

    const targetApp = applications.find((app) => app.id === highlightedApplicationId)

    if (!targetApp) {
      toast.error('The application is no longer available')
      return undefined
    }

    const timer = window.setTimeout(() => {
      document.getElementById(`application-${highlightedApplicationId}`)?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      })

      if (searchParams.get('take_quiz') === '1' && !(targetApp.quiz_responses_count || targetApp.quiz_responses?.length)) {
        openQuiz(targetApp)
      }
    }, 140)

    return () => window.clearTimeout(timer)
  }, [applications, highlightedApplicationId, loading, searchParams])

  const stats = useMemo(() => {
    const scored = applications.filter((app) => numberValue(app.final_score) > 0)
    const average = scored.length
      ? Math.round(scored.reduce((total, app) => total + numberValue(app.final_score), 0) / scored.length)
      : 0

    return {
      total: applications.length,
      pending: applications.filter((app) => app.status === 'pending').length,
      inProgress: applications.filter((app) => ['screening', 'shortlisted', 'interview', 'offered', 'hired'].includes(app.status)).length,
      withdrawn: applications.filter((app) => app.status === 'withdrawn').length,
      average,
    }
  }, [applications])

  const filteredApplications = useMemo(() => {
    const query = search.trim().toLowerCase()

    return applications.filter((app) => {
      const job = app.job_posting
      const company = job?.company
      const matchesFilter = activeFilter === 'all' || app.status === activeFilter
      const matchesSearch = !query ||
        job?.title?.toLowerCase().includes(query) ||
        company?.name?.toLowerCase().includes(query) ||
        app.skill_gaps?.some((gap) => gap.missing_skill?.toLowerCase().includes(query))

      return matchesFilter && matchesSearch
    })
  }, [activeFilter, applications, search])

  const updateApplication = (applicationId, patch) => {
    setApplications((current) => current.map((app) => (
      app.id === applicationId ? { ...app, ...patch } : app
    )))
  }

  const openQuiz = async (application) => {
    const companyId = application.job_posting?.company_id || application.job_posting?.company?.id

    if (!companyId) {
      toast.error('Company quiz is not available for this application')
      return
    }

    autoSubmitTriggeredRef.current = false
    lastViolationAtRef.current = 0
    proctorArmedAtRef.current = Date.now() + 1800

    // Request browser full-screen for distraction-free whole-tab exam lock
    try {
      if (document.documentElement?.requestFullscreen && !document.fullscreenElement) {
        document.documentElement.requestFullscreen().catch(() => {})
      }
    } catch {
      // Full-tab fixed overlay still enforces full-screen viewport coverage
    }

    setQuizModal({
      open: true,
      application,
      questions: [],
      answers: {},
      loading: true,
      submitting: false,
      timeLimitSeconds: 600,
      remainingSeconds: 600,
      tabSwitches: 0,
      maxTabSwitches: 1,
      warningMessage: '',
    })

    try {
      // Fetch role-tailored and randomized questions + server-side timer for this application
      let res
      try {
        res = await api.get(`/applications/${application.id}/quiz-questions`)
      } catch (err) {
        if (err?.response?.status === 409) {
          throw err
        }
        res = await api.get(`/companies/${companyId}/quiz-questions`)
      }

      const payloadData = res.data
      const loadedQuestions = Array.isArray(payloadData) ? payloadData : (payloadData?.questions || [])
      const timeLimitSeconds = Number(payloadData?.time_limit_seconds) || 600
      const remainingSeconds = payloadData?.remaining_seconds !== undefined
        ? Number(payloadData.remaining_seconds)
        : timeLimitSeconds
      const existingTabSwitches = Number(payloadData?.tab_switches || 0)
      const maxTabSwitches = Number(payloadData?.max_tab_switches) || 1

      // Grace period after questions mount so fullscreen transition does not false-trigger blur
      proctorArmedAtRef.current = Date.now() + 1200

      setQuizModal((current) => ({
        ...current,
        questions: loadedQuestions,
        loading: false,
        timeLimitSeconds,
        remainingSeconds,
        tabSwitches: existingTabSwitches,
        maxTabSwitches,
        warningMessage: existingTabSwitches > 0
          ? `Security alert: ${existingTabSwitches} tab switch already recorded.`
          : '',
      }))
    } catch (err) {
      if (document.fullscreenElement) {
        document.exitFullscreen?.().catch(() => {})
      }
      toast.error(err.response?.data?.message || 'Failed to load quiz')
      setQuizModal((current) => ({
        ...current,
        open: false,
        loading: false,
      }))
    }
  }

  const closeQuiz = (force = false) => {
    if (!force && quizStateRef.current.submitting) return

    if (!force && quizStateRef.current.open && quizStateRef.current.questions.length > 0 && !autoSubmitTriggeredRef.current) {
      ignoreBlurRef.current = true
      const confirmed = window.confirm(
        'Your quiz timer continues running on the server even if you close this window. Are you sure you want to exit?'
      )
      window.setTimeout(() => {
        ignoreBlurRef.current = false
      }, 250)
      if (!confirmed) return
    }

    if (document.fullscreenElement) {
      document.exitFullscreen?.().catch(() => {})
    }

    setQuizModal({
      open: false,
      application: null,
      questions: [],
      answers: {},
      loading: false,
      submitting: false,
      timeLimitSeconds: 600,
      remainingSeconds: 600,
      tabSwitches: 0,
      maxTabSwitches: 1,
      warningMessage: '',
    })
  }

  const selectAnswer = (questionId, answer) => {
    setQuizModal((current) => ({
      ...current,
      answers: {
        ...current.answers,
        [questionId]: answer,
      },
    }))
  }

  const submitQuiz = useCallback(async (submissionReason = 'completed') => {
    const state = quizStateRef.current
    if (!state.application || state.submitting) return

    const isAuto = submissionReason !== 'completed'

    if (!isAuto) {
      const unanswered = state.questions.find((question) => !state.answers[question.id])
      if (unanswered) {
        toast.error('Please answer every quiz question')
        return
      }
    } else if (autoSubmitTriggeredRef.current) {
      return
    }

    if (isAuto) {
      autoSubmitTriggeredRef.current = true
    }

    setQuizModal((current) => ({ ...current, submitting: true }))

    try {
      const answeredItems = state.questions
        .filter((question) => Boolean(state.answers[question.id]))
        .map((question) => ({
          question_id: question.id,
          selected_answer: state.answers[question.id],
        }))

      const payload = {
        answers: answeredItems,
        tab_switches: state.tabSwitches,
        auto_submitted: isAuto,
        submission_reason: submissionReason,
      }
      const res = await api.post(`/applications/${state.application.id}/submit-quiz`, payload)

      updateApplication(state.application.id, {
        soft_skill_score: res.data.soft_skill_score,
        final_score: res.data.final_score,
        quiz_responses_count: answeredItems.length || state.questions.length,
        quiz_proctoring_status: res.data.quiz_proctoring_status,
        quiz_tab_switches: res.data.quiz_tab_switches,
        quiz_auto_submitted: res.data.quiz_auto_submitted,
      })

      if (submissionReason === 'tab_switch_violation') {
        toast.error(`Quiz auto-submitted due to repeated tab/window switches (${res.data.soft_skill_score}%).`)
      } else if (submissionReason === 'time_expired') {
        toast.error(`Time expired! Quiz was auto-submitted (${res.data.soft_skill_score}%).`)
      } else {
        toast.success(`Quiz submitted. Soft skill score: ${res.data.soft_skill_score}%`)
      }
      closeQuiz(true)
    } catch (err) {
      if (isAuto) {
        autoSubmitTriggeredRef.current = false
      }
      toast.error(err.response?.data?.message || 'Failed to submit quiz')
    } finally {
      setQuizModal((current) => (
        current.open ? { ...current, submitting: false } : current
      ))
    }
  }, [])

  // Live 1-second Countdown Timer while quiz is active
  useEffect(() => {
    if (!quizModal.open || quizModal.loading || quizModal.submitting || quizModal.questions.length === 0) {
      return undefined
    }

    if (quizModal.remainingSeconds <= 0) {
      submitQuiz('time_expired')
      return undefined
    }

    const interval = window.setInterval(() => {
      setQuizModal((current) => {
        if (!current.open || current.submitting) return current
        const next = Math.max(0, current.remainingSeconds - 1)
        return { ...current, remainingSeconds: next }
      })
    }, 1000)

    return () => window.clearInterval(interval)
  }, [quizModal.open, quizModal.loading, quizModal.submitting, quizModal.questions.length, quizModal.remainingSeconds <= 0, submitQuiz])

  // Proctoring Guard: detect new tab opens, tab switches, window focus loss, shortcuts, and unload
  useEffect(() => {
    if (!quizModal.open || quizModal.loading || quizModal.submitting || quizModal.questions.length === 0) {
      return undefined
    }

    const registerViolation = (sourceLabel) => {
      if (ignoreBlurRef.current) return
      const now = Date.now()
      // Skip initial mount/fullscreen transition window & debounce dual visibility+blur events
      if (now < proctorArmedAtRef.current) return
      if (now - lastViolationAtRef.current < 900) return
      lastViolationAtRef.current = now

      const currentState = quizStateRef.current
      if (!currentState.open || currentState.submitting || autoSubmitTriggeredRef.current) return

      const nextCount = (currentState.tabSwitches || 0) + 1
      const maxAllowed = currentState.maxTabSwitches || 1

      // Persist strike on backend immediately so page refresh cannot bypass counter
      if (currentState.application?.id) {
        api.post(`/applications/${currentState.application.id}/quiz-proctor-event`, {
          event_type: sourceLabel,
        }).catch(() => {})
      }

      if (nextCount >= maxAllowed) {
        setQuizModal((c) => ({
          ...c,
          tabSwitches: nextCount,
          warningMessage: `🚨 Security Violation: Auto-submitting your quiz immediately because you switched tabs or opened another window.`,
        }))
        submitQuiz('tab_switch_violation')
      } else {
        const remainingStrikes = maxAllowed - nextCount
        const warnText = `⚠️ Tab/window switch detected (${nextCount}/${maxAllowed}). Stay on this tab — ${remainingStrikes} more violation${remainingStrikes === 1 ? '' : 's'} will auto-submit your quiz!`
        setQuizModal((c) => ({
          ...c,
          tabSwitches: nextCount,
          warningMessage: warnText,
        }))
        toast.error(warnText, { duration: 4500 })
      }
    }

    const handleVisibilityChange = () => {
      if (document.hidden) {
        registerViolation('tab_switch')
      }
    }

    const handleWindowBlur = () => {
      registerViolation('window_blur')
    }

    const handleKeyDown = (event) => {
      const key = (event.key || '').toLowerCase()
      const hasModifier = event.ctrlKey || event.metaKey
      if (
        event.key === 'F12' ||
        (hasModifier && ['c', 'x', 'u', 't', 'n'].includes(key)) ||
        (hasModifier && event.shiftKey && ['i', 'j', 'c'].includes(key))
      ) {
        event.preventDefault()
        toast.error('Copying, DevTools, and new-tab shortcuts are blocked during this proctored quiz.')
      }
    }

    const handleBeforeUnload = (event) => {
      event.preventDefault()
      event.returnValue = ''
    }

    document.addEventListener('visibilitychange', handleVisibilityChange)
    window.addEventListener('blur', handleWindowBlur)
    window.addEventListener('keydown', handleKeyDown)
    window.addEventListener('beforeunload', handleBeforeUnload)

    return () => {
      document.removeEventListener('visibilitychange', handleVisibilityChange)
      window.removeEventListener('blur', handleWindowBlur)
      window.removeEventListener('keydown', handleKeyDown)
      window.removeEventListener('beforeunload', handleBeforeUnload)
    }
  }, [quizModal.open, quizModal.loading, quizModal.submitting, quizModal.questions.length, submitQuiz])

  const openWithdraw = (application) => {
    setWithdrawModal({
      open: true,
      application,
      reason: '',
      loading: false,
    })
  }

  const closeWithdraw = () => {
    if (withdrawModal.loading) return

    setWithdrawModal({
      open: false,
      application: null,
      reason: '',
      loading: false,
    })
  }

  const confirmWithdraw = async () => {
    if (!withdrawModal.application) return
    const reason = withdrawModal.reason.trim()

    if (reason.length < 5) {
      toast.error('Please add a short withdrawal reason')
      return
    }

    setWithdrawModal((current) => ({ ...current, loading: true }))

    try {
      const res = await api.post(`/applications/${withdrawModal.application.id}/withdraw`, {
        withdraw_reason: reason,
      })
      updateApplication(withdrawModal.application.id, res.data.application)
      toast.success('Application withdrawn')
      closeWithdraw()
    } catch (err) {
      toast.error(err.response?.data?.message || 'Failed to withdraw application')
      setWithdrawModal((current) => ({ ...current, loading: false }))
    }
  }

  const renderTimeline = (app) => {
    const finalScore = numberValue(app.final_score)
    const quizSubmitted = numberValue(app.quiz_responses_count) > 0 ||
      (app.soft_skill_score !== null && app.soft_skill_score !== undefined)
    const reviewed = !['pending', 'withdrawn'].includes(app.status)
    const withdrawn = app.status === 'withdrawn'
    const finalStage = ['offered', 'hired', 'rejected'].includes(app.status)

    return (
      <div className="space-y-4">
        <TimelineStep
          done
          icon={FileText}
          label="Application submitted"
          detail={`Applied on ${formatDate(app.created_at)}`}
        />
        <TimelineStep
          done={finalScore > 0}
          active={finalScore === 0}
          icon={TrendingUp}
          label="AI resume analysis"
          detail={finalScore > 0 ? `Final match score is ${finalScore}%` : 'Analysis is pending'}
        />
        <TimelineStep
          done={quizSubmitted}
          active={!quizSubmitted}
          icon={Brain}
          label="Soft skills quiz"
          detail={quizSubmitted ? `Quiz score is ${numberValue(app.soft_skill_score)}%` : 'Complete quiz to unlock the 20% score component'}
        />
        <TimelineStep
          done={reviewed}
          active={app.status === 'pending'}
          icon={Briefcase}
          label="Company review"
          detail={withdrawn ? 'Application was withdrawn before company review' : reviewed ? 'Recruiter has reviewed this application' : 'Waiting for recruiter decision'}
        />
        <TimelineStep
          done={Boolean(app.interview_scheduled_at)}
          active={['shortlisted', 'interview'].includes(app.status) && !app.interview_scheduled_at}
          icon={CalendarDays}
          label="Interview"
          detail={app.interview_scheduled_at
            ? `${interviewModeLabel(app.interview_mode)} on ${formatDateTime(app.interview_scheduled_at)}`
            : 'Interview details will appear here after recruiter schedules it'}
        />
        <TimelineStep
          done={finalStage}
          active={app.status === 'offered' || app.status === 'rejected' || withdrawn}
          icon={Award}
          label="Final update"
          detail={offerSummary(app)}
        />
      </div>
    )
  }

  const answeredQuizCount = quizModal.questions.filter((question) => quizModal.answers[question.id]).length

  return (
    <DashboardLayout>
      <div className="max-w-6xl mx-auto">
        <div className="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
          <div>
            <h1 className="text-2xl font-bold text-gray-900">Application Tracker</h1>
            <p className="text-gray-500 text-sm mt-1">Track your job applications, AI scores, and recruiter updates.</p>
          </div>
          <button
            onClick={() => navigate('/jobs')}
            className="w-full md:w-auto inline-flex items-center justify-center gap-2 px-4 py-2 rounded-full bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700"
          >
            <Briefcase className="w-4 h-4" />
            Browse jobs
          </button>
        </div>

        <div className="grid grid-cols-2 lg:grid-cols-5 gap-3 mb-6">
          <div className="bg-white border border-gray-100 rounded-xl p-4">
            <p className="text-xs font-semibold text-gray-500">Total applications</p>
            <p className="text-2xl font-bold text-gray-900 mt-1">{stats.total}</p>
          </div>
          <div className="bg-white border border-gray-100 rounded-xl p-4">
            <p className="text-xs font-semibold text-gray-500">Pending review</p>
            <p className="text-2xl font-bold text-amber-600 mt-1">{stats.pending}</p>
          </div>
          <div className="bg-white border border-gray-100 rounded-xl p-4">
            <p className="text-xs font-semibold text-gray-500">In progress</p>
            <p className="text-2xl font-bold text-sky-600 mt-1">{stats.inProgress}</p>
          </div>
          <div className="bg-white border border-gray-100 rounded-xl p-4">
            <p className="text-xs font-semibold text-gray-500">Withdrawn</p>
            <p className="text-2xl font-bold text-gray-600 mt-1">{stats.withdrawn}</p>
          </div>
          <div className="bg-white border border-gray-100 rounded-xl p-4">
            <p className="text-xs font-semibold text-gray-500">Average match</p>
            <p className="text-2xl font-bold text-indigo-600 mt-1">{stats.average}%</p>
          </div>
        </div>

        {applications.some((app) => !(app.quiz_responses_count || app.quiz_responses?.length) && app.status !== 'withdrawn') && (
          <div className="mb-6 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 via-purple-50 to-white p-4 sm:p-5 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 shadow-sm">
            <div className="flex items-start gap-3.5">
              <div className="w-10 h-10 rounded-xl bg-indigo-600 text-white flex items-center justify-center flex-shrink-0 shadow-sm shadow-indigo-200">
                <Sparkles className="w-5 h-5" />
              </div>
              <div>
                <div className="flex items-center gap-2">
                  <p className="text-sm font-bold text-gray-900">Skill Assessment Ready</p>
                  <span className="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase tracking-wide">Action Required</span>
                </div>
                <p className="text-xs text-gray-600 mt-0.5">
                  AI has automatically prepared your 5-minute skill assessment questions. Complete the quiz now to boost your soft skills score & qualify for auto-shortlisting!
                </p>
              </div>
            </div>
            <button
              type="button"
              onClick={() => {
                const pendingApp = applications.find((app) => !(app.quiz_responses_count || app.quiz_responses?.length) && app.status !== 'withdrawn')
                if (pendingApp) openQuiz(pendingApp)
              }}
              className="px-5 py-2.5 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 flex items-center gap-1.5 shadow-sm whitespace-nowrap flex-shrink-0"
            >
              <Sparkles className="w-4 h-4" />
              Take Assessment Now
            </button>
          </div>
        )}

        <div className="bg-white border border-gray-100 rounded-xl p-4 mb-6">
          <div className="flex flex-col lg:flex-row gap-3 lg:items-center justify-between">
            <div className="flex flex-wrap gap-2">
              {filters.map((filter) => (
                <button
                  key={filter.key}
                  onClick={() => setActiveFilter(filter.key)}
                  className={`px-4 py-2 rounded-full text-sm font-semibold border ${activeFilter === filter.key
                    ? 'bg-indigo-600 border-indigo-600 text-white'
                    : 'border-gray-200 text-gray-600 hover:border-indigo-200 hover:text-indigo-600'
                    }`}
                >
                  {filter.label}
                </button>
              ))}
            </div>

            <div className="relative w-full lg:w-80">
              <Search className="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
              <input
                value={search}
                onChange={(event) => setSearch(event.target.value)}
                placeholder="Search applications..."
                className="w-full pl-10 pr-10 py-2.5 rounded-full border border-gray-200 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
              />
              {search && (
                <button onClick={() => setSearch('')} className="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                  <X className="w-4 h-4" />
                </button>
              )}
            </div>
          </div>
        </div>

        {loading ? (
          <PageContentLoader
            title="Loading Your Job Applications..."
            subtitle="Fetching application timeline, match scores, assessment status, and interview schedules..."
            type="list"
            count={4}
          />
        ) : filteredApplications.length === 0 ? (
          <div className="bg-white rounded-xl border border-dashed border-gray-200 p-14 text-center">
            <ClipboardList className="w-14 h-14 mx-auto mb-4 text-gray-200" />
            <h3 className="font-bold text-gray-800 mb-2">No applications found</h3>
            <p className="text-gray-500 text-sm">Try another filter or apply to a job from Browse Jobs.</p>
          </div>
        ) : (
          <div className="space-y-3">
            {filteredApplications.map((app, index) => {
              const job = app.job_posting
              const company = job?.company
              const status = statusConfig(app.status)
              const StatusIcon = status.icon
              const isExpanded = expanded === app.id
              const finalScore = numberValue(app.final_score)
              const skillGaps = getEffectiveSkillGaps(app, job)
              const quizSubmitted = numberValue(app.quiz_responses_count) > 0 ||
                (app.soft_skill_score !== null && app.soft_skill_score !== undefined)
              const showOfferDetails = ['offered', 'hired'].includes(app.status)

              return (
                <motion.div
                  id={`application-${app.id}`}
                  key={app.id}
                  initial={{ opacity: 0, y: 18 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: index * 0.04 }}
                  className={`bg-white rounded-xl border hover:border-indigo-100 hover:shadow-sm transition-all overflow-hidden ${highlightedApplicationId === app.id
                    ? 'border-indigo-300 ring-2 ring-indigo-500 ring-offset-4 ring-offset-[#f3f2ef]'
                    : 'border-gray-100'
                    }`}
                >
                  <div className="flex flex-col sm:flex-row sm:items-center gap-4 p-4 sm:p-5">
                    <CompanyLogo company={company} size="md" />

                    <div className="flex-1 min-w-0">
                      <p className="font-bold text-gray-900 truncate">{job?.title || 'Job Position'}</p>
                      <p className="text-sm text-gray-500 truncate">{company?.name || 'Company'}</p>
                      <p className="text-xs text-gray-400 mt-1 flex items-center gap-1">
                        <CalendarDays className="w-3.5 h-3.5" />
                        Applied {formatDate(app.created_at)}
                      </p>
                    </div>

                    <div className={`hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold border ${status.className}`}>
                      <StatusIcon className="w-4 h-4" />
                      {status.label}
                    </div>

                    <div className={`text-center flex-shrink-0 w-full sm:w-24 border rounded-xl px-3 py-2 ${scoreBoxClass(finalScore)}`}>
                      <p className="text-2xl font-bold">{finalScore ? `${finalScore}%` : '--'}</p>
                      <p className="text-xs font-semibold">Match</p>
                    </div>

                    <button
                      onClick={() => setExpanded(isExpanded ? null : app.id)}
                      className="self-end sm:self-auto text-gray-400 hover:text-indigo-500 transition-colors"
                      aria-label={isExpanded ? 'Collapse application' : 'Expand application'}
                    >
                      {isExpanded ? <ChevronUp className="w-5 h-5" /> : <ChevronDown className="w-5 h-5" />}
                    </button>
                  </div>

                  {isExpanded && (
                    <motion.div
                      initial={{ opacity: 0, height: 0 }}
                      animate={{ opacity: 1, height: 'auto' }}
                      className="px-5 pb-5 border-t border-gray-50"
                    >
                      <div className="pt-5 grid lg:grid-cols-[1fr_1fr] gap-6">
                        <div>
                          <h4 className="text-sm font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <TrendingUp className="w-4 h-4 text-indigo-500" />
                            ATS Scoring Rubric Breakdown
                          </h4>
                          <div className="space-y-2.5">
                            <ScoreBar label="Skills Match" weight={`${job?.weight_skills ?? 35}%`} value={app.skill_gap_score || app.similarity_score} />
                            <ScoreBar
                              label="Education Requirement"
                              weight={`${job?.weight_education ?? 25}%`}
                              value={app.education_score !== null && app.education_score !== undefined ? app.education_score : (app.education_match_status === 'below_minimum' ? 10 : 100)}
                            />
                            <ScoreBar
                              label="Experience Level"
                              weight={`${job?.weight_experience ?? 20}%`}
                              value={app.experience_score !== null && app.experience_score !== undefined ? app.experience_score : 100}
                            />
                            <ScoreBar label="Soft Skills Assessment" weight={`${job?.weight_quiz ?? 20}%`} value={app.soft_skill_score} />
                          </div>

                          <div className="mt-3 p-2.5 rounded-xl border text-xs flex items-center gap-2 font-medium bg-slate-50 border-slate-200">
                            {app.education_match_status === 'below_minimum' ? (
                              <>
                                <span className="w-2 h-2 rounded-full bg-red-500 flex-shrink-0" />
                                <span className="text-red-700 font-semibold">
                                  ⚠ Education Below Requirement: Role requires {job?.min_education ? job.min_education.toUpperCase() : 'BS Degree'}. ATS rubric penalty applied.
                                </span>
                              </>
                            ) : app.education_match_status === 'exceeded' ? (
                              <>
                                <span className="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0" />
                                <span className="text-emerald-700 font-semibold">
                                  ✓ Academic Qualification Exceeded (Master / PhD credential advantage)
                                </span>
                              </>
                            ) : (
                              <>
                                <span className="w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0" />
                                <span className="text-emerald-700 font-semibold">
                                  ✓ Academic Qualification Met ({job?.min_education ? job.min_education.toUpperCase() : 'BS Degree'})
                                </span>
                              </>
                            )}
                          </div>

                          <div className="mt-4 pt-4 border-t border-gray-100 flex items-center justify-between">
                            <span className="font-bold text-gray-900">Final Score</span>
                            <span className={`font-bold text-xl ${scoreColor(finalScore)}`}>{finalScore || 0}%</span>
                          </div>
                        </div>

                        <div>
                          <h4 className="text-sm font-bold text-gray-900 mb-4">Application Timeline</h4>
                          {renderTimeline(app)}
                        </div>
                      </div>

                      <div className="mt-5 pt-5 border-t border-gray-100 grid lg:grid-cols-[1.1fr_0.9fr] gap-4">
                        <div className="rounded-xl border border-gray-100 p-4">
                          <h4 className="text-sm font-bold text-gray-900 mb-3 flex items-center gap-2">
                            <FileText className="w-4 h-4 text-indigo-500" />
                            Cover letter
                          </h4>
                          {app.cover_letter ? (
                            <p className="text-sm text-gray-600 leading-relaxed whitespace-pre-line">{app.cover_letter}</p>
                          ) : (
                            <p className="text-sm text-gray-400">No cover letter was added with this application.</p>
                          )}
                        </div>

                        <div className="rounded-xl border border-gray-100 p-4">
                          <h4 className="text-sm font-bold text-gray-900 mb-3">Application details</h4>
                          <div className="space-y-3 text-sm">
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500">Company</span>
                              <span className="font-semibold text-gray-900 text-right">{company?.name || 'Company'}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500">Status</span>
                              <span className="font-semibold text-gray-900 text-right">{status.label}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500">Applied</span>
                              <span className="font-semibold text-gray-900 text-right">{formatDate(app.created_at)}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500 inline-flex items-center gap-1">
                                <MapPin className="w-3.5 h-3.5" />
                                Location
                              </span>
                              <span className="font-semibold text-gray-900 text-right">{job?.location || 'Location not set'}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500">Role setup</span>
                              <span className="font-semibold text-gray-900 text-right">{formatJobType(job?.job_type)} - {formatWorkMode(job?.work_mode)}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500 inline-flex items-center gap-1">
                                <Banknote className="w-3.5 h-3.5" />
                                Salary
                              </span>
                              <span className="font-semibold text-gray-900 text-right">{formatSalary(job)}</span>
                            </div>
                            <div className="flex items-start justify-between gap-4">
                              <span className="text-gray-500 inline-flex items-center gap-1">
                                <Timer className="w-3.5 h-3.5" />
                                Deadline
                              </span>
                              <span className="font-semibold text-gray-900 text-right">{formatDeadline(job)}</span>
                            </div>
                            {app.status === 'withdrawn' && (
                              <div className="flex items-start justify-between gap-4">
                                <span className="text-gray-500">Withdrawn</span>
                                <span className="font-semibold text-gray-900 text-right">{formatDate(app.withdrawn_at || app.updated_at)}</span>
                              </div>
                            )}
                          </div>
                          {app.interview_scheduled_at && (
                            <div className="mt-4 pt-4 border-t border-gray-100">
                              <div className="rounded-xl border border-indigo-100 bg-indigo-50 p-3">
                                <p className="text-sm font-bold text-indigo-950 flex items-center gap-2">
                                  <CalendarDays className="w-4 h-4 text-indigo-600" />
                                  Interview scheduled
                                </p>
                                <p className="text-sm font-semibold text-indigo-900 mt-2">
                                  {formatDateTime(app.interview_scheduled_at)}
                                </p>
                                <p className="text-xs text-indigo-700 mt-1">{interviewModeLabel(app.interview_mode)}</p>
                                {app.interview_location && (
                                  <p className="text-sm text-indigo-800 mt-3 break-words">{app.interview_location}</p>
                                )}
                                {app.interview_notes && (
                                  <p className="text-sm text-indigo-800/80 mt-3 leading-relaxed whitespace-pre-line">{app.interview_notes}</p>
                                )}
                              </div>
                            </div>
                          )}
                          {showOfferDetails && (
                            <div className="mt-4 pt-4 border-t border-gray-100">
                              <div className="rounded-xl border border-violet-100 bg-violet-50 p-3">
                                <p className="text-sm font-bold text-violet-950 flex items-center gap-2">
                                  <Award className="w-4 h-4 text-violet-600" />
                                  {app.status === 'hired' ? 'Hiring details' : 'Offer details'}
                                </p>
                                <div className="mt-3 space-y-2 text-sm">
                                  <div className="flex items-start justify-between gap-4">
                                    <span className="text-violet-700">Offer</span>
                                    <span className="font-semibold text-violet-950 text-right">{app.offer_title || job?.title || 'Offer update'}</span>
                                  </div>
                                  {app.offer_compensation && (
                                    <div className="flex items-start justify-between gap-4">
                                      <span className="text-violet-700">Compensation</span>
                                      <span className="font-semibold text-violet-950 text-right">{app.offer_compensation}</span>
                                    </div>
                                  )}
                                  {app.offer_start_date && (
                                    <div className="flex items-start justify-between gap-4">
                                      <span className="text-violet-700">Start date</span>
                                      <span className="font-semibold text-violet-950 text-right">{formatDate(app.offer_start_date)}</span>
                                    </div>
                                  )}
                                  {app.offer_sent_at && (
                                    <div className="flex items-start justify-between gap-4">
                                      <span className="text-violet-700">Sent</span>
                                      <span className="font-semibold text-violet-950 text-right">{formatDate(app.offer_sent_at)}</span>
                                    </div>
                                  )}
                                  {app.hired_at && (
                                    <div className="flex items-start justify-between gap-4">
                                      <span className="text-violet-700">Hired on</span>
                                      <span className="font-semibold text-violet-950 text-right">{formatDate(app.hired_at)}</span>
                                    </div>
                                  )}
                                </div>
                                {app.offer_notes && (
                                  <p className="mt-3 text-sm text-violet-900 leading-relaxed whitespace-pre-line">{app.offer_notes}</p>
                                )}
                              </div>
                            </div>
                          )}
                          {job?.required_skills && (
                            <div className="mt-4 pt-4 border-t border-gray-100">
                              <p className="text-xs font-bold uppercase text-gray-400 mb-2">Job skills</p>
                              <div className="flex flex-wrap gap-2">
                                {job.required_skills.split(',').map((skill) => skill.trim()).filter(Boolean).slice(0, 8).map((skill) => (
                                  <span key={skill} className="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-100 text-xs font-semibold">
                                    {skill}
                                  </span>
                                ))}
                              </div>
                            </div>
                          )}
                        </div>
                      </div>

                      {app.status === 'withdrawn' && app.withdraw_reason && (
                        <div className="mt-4 rounded-xl border border-red-100 bg-red-50 p-4">
                          <h4 className="text-sm font-bold text-red-700 mb-1">Withdrawal reason</h4>
                          <p className="text-sm text-red-700 leading-relaxed whitespace-pre-line">{app.withdraw_reason}</p>
                        </div>
                      )}

                      <div className="mt-5 pt-5 border-t border-gray-100">
                        {app.status === 'rejected' && (
                          <div className="mb-4 rounded-xl border border-rose-200 bg-rose-50/70 p-4">
                            <div className="flex items-start gap-3">
                              <AlertTriangle className="w-5 h-5 text-rose-600 mt-0.5 shrink-0" />
                              <div className="flex-1 min-w-0">
                                <h4 className="text-sm font-bold text-rose-900">Application Decision: Not Selected (Match Score: {finalScore}%)</h4>
                                <p className="text-xs text-rose-700 mt-1 leading-relaxed">
                                  The hiring team evaluated this application. While you were not selected for this opening, bridging the skill gaps below will significantly boost your qualifications for future opportunities.
                                </p>
                                {app.company_notes && (
                                  <p className="text-xs font-semibold text-rose-800 mt-2 bg-white/80 border border-rose-200 rounded-lg p-2.5">
                                    <span className="font-bold text-rose-950">Company Feedback:</span> {app.company_notes}
                                  </p>
                                )}
                              </div>
                            </div>
                          </div>
                        )}

                        {app.status !== 'rejected' && finalScore > 0 && finalScore < 75 && (
                          <div className="mb-4 rounded-xl border border-amber-200 bg-amber-50/70 p-3.5">
                            <div className="flex items-start gap-2.5">
                              <AlertTriangle className="w-4 h-4 text-amber-600 mt-0.5 shrink-0" />
                              <div>
                                <h4 className="text-xs font-bold text-amber-900">Skill Gap Alert (Match Score: {finalScore}%)</h4>
                                <p className="text-[11px] text-amber-700 mt-0.5 leading-relaxed">
                                  Your resume partially matches the required competencies. We recommend taking the curated courses below to strengthen your candidacy.
                                </p>
                              </div>
                            </div>
                          </div>
                        )}

                        <div className="flex items-center justify-between gap-2 mb-3">
                          <h4 className="text-sm font-bold text-gray-900 flex items-center gap-2">
                            <GraduationCap className="w-4 h-4 text-indigo-600" />
                            Skill Gaps & Recommended Upskilling Courses
                          </h4>
                          {skillGaps.length > 0 && (
                            <span className="text-[11px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-2 py-0.5 rounded-md">
                              {skillGaps.length} skill {skillGaps.length === 1 ? 'gap' : 'gaps'} identified
                            </span>
                          )}
                        </div>

                        {skillGaps.length > 0 ? (
                          <div className="space-y-3">
                            <div className="grid sm:grid-cols-2 gap-3">
                              {skillGaps.map((gap) => {
                                const url = gap.course_url || ''
                                const platform = (gap.course_platform || '').toLowerCase()
                                const isYoutube = url.includes('youtube.com') || platform.includes('youtube')
                                const isCoursera = url.includes('coursera.org') || platform.includes('coursera')
                                const isFcc = url.includes('freecodecamp') || platform.includes('freecodecamp')

                                let badgeText = gap.course_platform || 'Course'
                                let badgeClass = 'text-indigo-700 bg-indigo-50 border-indigo-200'
                                let btnText = 'Explore Course'
                                let btnClass = 'text-indigo-600 bg-white border-indigo-200 hover:bg-indigo-600 hover:text-white'

                                if (isYoutube) {
                                  badgeText = 'YouTube Video'
                                  badgeClass = 'text-red-700 bg-red-50 border-red-200'
                                  btnText = 'Watch Free on YouTube'
                                  btnClass = 'text-red-700 bg-white border-red-200 hover:bg-red-600 hover:text-white'
                                } else if (isCoursera) {
                                  badgeText = 'Coursera'
                                  badgeClass = 'text-blue-700 bg-blue-50 border-blue-200'
                                  btnText = 'Learn on Coursera'
                                  btnClass = 'text-blue-700 bg-white border-blue-200 hover:bg-blue-600 hover:text-white'
                                } else if (isFcc) {
                                  badgeText = 'freeCodeCamp'
                                  badgeClass = 'text-emerald-800 bg-emerald-50 border-emerald-200'
                                  btnText = 'Open on freeCodeCamp'
                                  btnClass = 'text-emerald-800 bg-white border-emerald-200 hover:bg-emerald-600 hover:text-white'
                                }

                                return (
                                  <div
                                    key={gap.id || gap.missing_skill}
                                    className="rounded-xl border border-gray-100 bg-gradient-to-br from-gray-50/50 via-white to-gray-50/30 p-3.5 flex flex-col justify-between gap-3 shadow-sm hover:border-gray-300 transition-colors"
                                  >
                                    <div>
                                      <div className="flex items-center justify-between gap-2 mb-1.5">
                                        <span className="text-xs bg-red-50 text-red-700 border border-red-200/80 px-2.5 py-0.5 rounded-full font-bold">
                                          {gap.missing_skill}
                                        </span>
                                        <span className={`text-[10px] font-extrabold uppercase tracking-wider px-2 py-0.5 rounded-md border ${badgeClass}`}>
                                          {badgeText}
                                        </span>
                                      </div>
                                      <p className="text-xs font-bold text-gray-900 line-clamp-2 mt-1">
                                        {gap.course_title || `Mastering ${gap.missing_skill}`}
                                      </p>
                                      <p className="text-[11px] text-gray-500 mt-0.5">
                                        {gap.recommendation || `Learn ${gap.missing_skill} to boost future match scores.`}
                                      </p>
                                    </div>

                                    {gap.course_url && (
                                      isYoutube ? (
                                        <button
                                          type="button"
                                          onClick={() => openVideoModal(gap.course_title, gap.missing_skill, gap.course_url)}
                                          className="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border border-red-200 text-red-700 bg-white hover:bg-red-600 hover:text-white transition-all shadow-2xs mt-1"
                                        >
                                          <PlayCircle className="w-3.5 h-3.5" />
                                          <span>Watch Video (In-App)</span>
                                        </button>
                                      ) : (
                                        <a
                                          href={gap.course_url}
                                          target="_blank"
                                          rel="noopener noreferrer"
                                          className={`inline-flex items-center justify-center gap-1.5 px-3 py-1.5 text-xs font-semibold rounded-lg border transition-all shadow-2xs mt-1 ${btnClass}`}
                                        >
                                          <BookOpen className="w-3.5 h-3.5" />
                                          {btnText}
                                          <ExternalLink className="w-3 h-3 ml-0.5 opacity-80" />
                                        </a>
                                      )
                                    )}
                                  </div>
                                )
                              })}
                            </div>
                          </div>
                        ) : app.status === 'rejected' ? (
                          <div className="bg-slate-50 border border-slate-200 rounded-xl p-3.5">
                            <p className="text-sm text-slate-700 font-semibold flex items-center gap-2">
                              <AlertTriangle className="w-4 h-4 text-amber-500 shrink-0" />
                              This application was reviewed against role requirements. We suggest exploring recommended training paths or roles that closely align with your profile.
                            </p>
                          </div>
                        ) : (
                          <div className="bg-emerald-50 border border-emerald-100 rounded-xl p-3">
                            <p className="text-sm text-emerald-700 font-semibold flex items-center gap-2">
                              <CheckCircle className="w-4 h-4" />
                              No skill gaps found for this application. Great job!
                            </p>
                          </div>
                        )}
                      </div>

                      <div className="mt-4 pt-4 border-t border-gray-100 flex flex-wrap lg:justify-end gap-2">
                        {app.status === 'withdrawn' ? (
                          <div className="px-4 py-2.5 rounded-full bg-gray-50 border border-gray-200 text-gray-600 text-sm font-semibold flex items-center justify-center gap-2">
                            <Undo2 className="w-4 h-4" />
                            Withdrawn
                          </div>
                        ) : quizSubmitted ? (
                          <div className="px-4 py-2.5 rounded-full bg-emerald-50 border border-emerald-100 text-emerald-700 text-sm font-semibold flex items-center justify-center gap-2">
                            <CheckCircle className="w-4 h-4" />
                            Quiz {numberValue(app.soft_skill_score)}%
                          </div>
                        ) : !['rejected', 'withdrawn', 'hired'].includes(app.status) ? (
                          <button
                            onClick={() => openQuiz(app)}
                            className="px-5 py-2.5 rounded-full bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 flex items-center justify-center gap-2"
                          >
                            <Brain className="w-4 h-4" />
                            Take soft skills quiz
                          </button>
                        ) : null}

                        {app.status === 'pending' && (
                          <button
                            onClick={() => openWithdraw(app)}
                            className="px-5 py-2.5 rounded-full border border-red-200 text-red-600 text-sm font-semibold hover:bg-red-50 flex items-center justify-center gap-2"
                          >
                            <XCircle className="w-4 h-4" />
                            Withdraw application
                          </button>
                        )}

                        <button
                          onClick={() => navigate(`/jobs/${job?.id}`)}
                          className="px-5 py-2.5 rounded-full border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50"
                        >
                          View job details
                        </button>
                      </div>
                    </motion.div>
                  )}
                </motion.div>
              )
            })}
          </div>
        )}
      </div>

      {quizModal.open && (
        <div
          className="fixed inset-0 z-[100] w-screen h-screen bg-slate-50 flex flex-col select-none overflow-hidden"
          onCopy={(e) => {
            e.preventDefault()
            toast.error('Copying quiz content is disabled during proctored assessment.')
          }}
          onCut={(e) => e.preventDefault()}
          onContextMenu={(e) => {
            e.preventDefault()
            toast.error('Right-click is disabled during proctored quiz.')
          }}
        >
          <div className="bg-white w-full h-full flex flex-col">
            <div className="px-4 sm:px-8 py-4 border-b border-gray-200 flex flex-wrap items-center justify-between gap-3 bg-white shadow-2xs">
              <div>
                <div className="flex items-center gap-2">
                  <h2 className="text-xl font-bold text-gray-900">Proctored Full-Screen Assessment</h2>
                  <span className="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-red-50 text-red-700 border border-red-200">
                    <ShieldCheck className="w-3.5 h-3.5" />
                    Zero-Tolerance Tab Lock
                  </span>
                </div>
                <p className="text-sm text-gray-500 mt-0.5">
                  {quizModal.application?.job_posting?.title || 'Application quiz'} · Whole-tab secure exam environment
                </p>
              </div>
              <div className="flex items-center gap-2.5">
                {!quizModal.loading && quizModal.questions.length > 0 && (
                  <>
                    <div
                      className={`px-3 py-1.5 rounded-xl border text-xs font-extrabold flex items-center gap-1.5 ${
                        quizModal.tabSwitches > 0
                          ? 'bg-red-50 border-red-200 text-red-700'
                          : 'bg-emerald-50 border-emerald-200 text-emerald-700'
                      }`}
                      title="Strict 1-Attempt Lock: Any tab switch auto-submits the quiz"
                    >
                      <ShieldAlert className="w-4 h-4" />
                      <span>Strict Mode · Switches: {quizModal.tabSwitches}/{quizModal.maxTabSwitches}</span>
                    </div>
                    <div
                      className={`px-3.5 py-1.5 rounded-xl border text-sm font-extrabold tabular-nums flex items-center gap-1.5 ${
                        quizModal.remainingSeconds <= 60
                          ? 'bg-red-600 border-red-700 text-white animate-pulse'
                          : quizModal.remainingSeconds <= 120
                            ? 'bg-amber-50 border-amber-300 text-amber-800'
                            : 'bg-indigo-50 border-indigo-200 text-indigo-800'
                      }`}
                    >
                      <Timer className="w-4 h-4" />
                      <span>
                        {String(Math.floor(quizModal.remainingSeconds / 60)).padStart(2, '0')}:
                        {String(quizModal.remainingSeconds % 60).padStart(2, '0')}
                      </span>
                    </div>
                  </>
                )}
                <button
                  onClick={() => closeQuiz(false)}
                  className="w-9 h-9 rounded-full hover:bg-gray-100 flex items-center justify-center text-gray-500"
                  aria-label="Close quiz"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>
            </div>

            <div className="flex-1 overflow-y-auto bg-slate-50/70 px-4 sm:px-8 py-6">
              <div className="max-w-4xl mx-auto">
              {quizModal.loading ? (
                <div className="py-24 text-center">
                  <Loader2 className="w-9 h-9 text-indigo-600 animate-spin mx-auto mb-3" />
                  <p className="text-sm font-semibold text-gray-700">Launching full-tab proctored quiz session...</p>
                </div>
              ) : quizModal.questions.length === 0 ? (
                <div className="py-24 text-center">
                  <Brain className="w-12 h-12 text-gray-300 mx-auto mb-3" />
                  <h3 className="font-bold text-gray-900">No quiz available</h3>
                  <p className="text-sm text-gray-500 mt-1">This company has not added soft-skill questions yet.</p>
                </div>
              ) : (
                <div className="space-y-4">
                  {quizModal.warningMessage && (
                    <div className="bg-red-50 border border-red-200 rounded-xl p-3.5 flex items-start gap-2.5 text-xs font-bold text-red-800">
                      <AlertTriangle className="w-4 h-4 text-red-600 flex-shrink-0 mt-0.5" />
                      <span>{quizModal.warningMessage}</span>
                    </div>
                  )}

                  <div className="bg-indigo-50 border border-indigo-100 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                      <p className="text-sm font-bold text-indigo-900">Strict Single-Attempt Proctored Mode</p>
                      <p className="text-xs text-indigo-700 mt-1">
                        This exam runs across the entire tab. <strong>Any new tab open, tab switch, or window change (even 1 attempt)</strong> or timer expiry will <strong>immediately auto-submit</strong> your quiz and flag the recruiter.
                      </p>
                    </div>
                    <span className="px-3 py-1 rounded-full bg-white border border-indigo-100 text-indigo-700 text-sm font-bold shrink-0">
                      {answeredQuizCount}/{quizModal.questions.length}
                    </span>
                  </div>

                  {quizModal.questions.map((question, index) => (
                    <div key={question.id} className="bg-white border border-gray-200/80 rounded-2xl p-5 shadow-2xs">
                      <div className="flex items-start justify-between gap-3 mb-3">
                        <div>
                          <span className="text-xs font-bold uppercase tracking-wide text-indigo-600">
                            {question.category || 'Soft skill'}
                          </span>
                          <h3 className="font-bold text-gray-900 mt-1">
                            {index + 1}. {question.question_text}
                          </h3>
                        </div>
                      </div>

                      <div className="grid sm:grid-cols-2 gap-2.5">
                        {(Array.isArray(question.options) ? question.options : []).map((option) => {
                          const optionLabel = String(option)
                          const selected = quizModal.answers[question.id] === optionLabel

                          return (
                            <button
                              key={optionLabel}
                              onClick={() => selectAnswer(question.id, optionLabel)}
                              className={`text-left px-4 py-3 rounded-xl border text-sm font-semibold transition-colors ${selected
                                ? 'bg-indigo-600 border-indigo-600 text-white'
                                : 'bg-white border-gray-200 text-gray-700 hover:border-indigo-200 hover:text-indigo-700'
                                }`}
                            >
                              {optionLabel}
                            </button>
                          )
                        })}
                      </div>
                    </div>
                  ))}
                </div>
              )}
              </div>
            </div>

            <div className="px-4 sm:px-8 py-4 border-t border-gray-200 bg-white">
              <div className="max-w-4xl mx-auto flex flex-col sm:flex-row sm:items-center justify-between gap-3">
              <p className="text-xs text-gray-500">
                {quizModal.questions.length > 0
                  ? `${quizModal.questions.length - answeredQuizCount} questions remaining`
                  : 'Quiz can be submitted once per application.'}
              </p>
              <div className="flex items-center gap-2">
                <button
                  onClick={() => closeQuiz(false)}
                  className="px-4 py-2 rounded-full border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50"
                >
                  Cancel
                </button>
                <button
                  onClick={() => submitQuiz('completed')}
                  disabled={
                    quizModal.loading ||
                    quizModal.submitting ||
                    quizModal.questions.length === 0 ||
                    answeredQuizCount !== quizModal.questions.length
                  }
                  className="px-5 py-2 rounded-full bg-indigo-600 text-white text-sm font-semibold hover:bg-indigo-700 disabled:opacity-60 flex items-center gap-2"
                >
                  {quizModal.submitting ? (
                    <Loader2 className="w-4 h-4 animate-spin" />
                  ) : (
                    <Send className="w-4 h-4" />
                  )}
                  {quizModal.submitting ? 'Submitting...' : 'Submit quiz'}
                </button>
              </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {withdrawModal.open && (
        <div className="fixed inset-0 z-50 bg-gray-900/40 flex items-center justify-center px-4">
          <div className="bg-white rounded-2xl shadow-xl w-full max-w-md overflow-hidden">
            <div className="px-6 py-5 border-b border-gray-100 flex items-start justify-between gap-4">
              <div>
                <h2 className="text-xl font-bold text-gray-900">Withdraw application?</h2>
                <p className="text-sm text-gray-500 mt-1">
                  {withdrawModal.application?.job_posting?.title || 'This application'}
                </p>
              </div>
              <button
                onClick={closeWithdraw}
                className="w-9 h-9 rounded-full hover:bg-gray-100 flex items-center justify-center text-gray-500"
                aria-label="Close withdraw confirmation"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="px-6 py-5">
              <p className="text-sm text-gray-600 leading-relaxed">
                This will remove your application from the company review queue. You can apply again later from the job details page.
              </p>

              <div className="mt-4">
                <p className="text-sm font-bold text-gray-900 mb-2">Reason for withdrawing</p>
                <div className="flex flex-wrap gap-2 mb-3">
                  {withdrawReasons.map((reason) => (
                    <button
                      key={reason}
                      type="button"
                      onClick={() => setWithdrawModal((current) => ({ ...current, reason }))}
                      disabled={withdrawModal.loading}
                      className={`px-3 py-1.5 rounded-full border text-xs font-semibold transition-colors ${withdrawModal.reason === reason
                        ? 'bg-red-50 border-red-200 text-red-600'
                        : 'border-gray-200 text-gray-600 hover:border-red-200 hover:text-red-600'
                        } disabled:opacity-60`}
                    >
                      {reason}
                    </button>
                  ))}
                </div>
                <textarea
                  value={withdrawModal.reason}
                  onChange={(event) => setWithdrawModal((current) => ({
                    ...current,
                    reason: event.target.value.slice(0, 1000),
                  }))}
                  rows={4}
                  placeholder="Add a short reason..."
                  disabled={withdrawModal.loading}
                  className="w-full rounded-xl border border-gray-200 px-4 py-3 text-sm text-gray-800 focus:outline-none focus:ring-2 focus:ring-red-500 resize-none disabled:opacity-60"
                />
                <p className="text-xs text-gray-400 text-right mt-1">{withdrawModal.reason.length}/1000</p>
              </div>
            </div>

            <div className="px-6 py-4 border-t border-gray-100 bg-white flex justify-end gap-2">
              <button
                onClick={closeWithdraw}
                className="px-4 py-2 rounded-full border border-gray-200 text-gray-700 text-sm font-semibold hover:bg-gray-50"
              >
                Cancel
              </button>
              <button
                onClick={confirmWithdraw}
                disabled={withdrawModal.loading || withdrawModal.reason.trim().length < 5}
                className="px-5 py-2 rounded-full bg-red-600 text-white text-sm font-semibold hover:bg-red-700 disabled:opacity-60 flex items-center gap-2"
              >
                {withdrawModal.loading ? (
                  <Loader2 className="w-4 h-4 animate-spin" />
                ) : (
                  <Undo2 className="w-4 h-4" />
                )}
                {withdrawModal.loading ? 'Withdrawing...' : 'Withdraw'}
              </button>
            </div>
          </div>
        </div>
      )}

      {videoModal.open && (
        <div className="fixed inset-0 z-50 bg-gray-900/60 backdrop-blur-xs flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl shadow-2xl w-full max-w-4xl overflow-hidden flex flex-col border border-gray-100">
            <div className="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-4 bg-gray-50/70">
              <div className="flex items-center gap-3">
                <div className="w-9 h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center flex-shrink-0">
                  <PlayCircle className="w-5 h-5" />
                </div>
                <div>
                  <h3 className="text-base font-bold text-gray-900 line-clamp-1">{videoModal.title}</h3>
                  <div className="flex items-center gap-2 mt-0.5">
                    {videoModal.skill && (
                      <span className="text-[10px] font-bold text-red-700 bg-red-50 border border-red-200 px-2 py-0.5 rounded-full uppercase">
                        {videoModal.skill}
                      </span>
                    )}
                    <span className="text-xs text-gray-500">In-App Tutorial Player</span>
                  </div>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <a
                  href={videoModal.url}
                  target="_blank"
                  rel="noopener noreferrer"
                  className="px-3 py-1.5 rounded-lg border border-gray-200 text-gray-700 text-xs font-semibold hover:bg-gray-100 flex items-center gap-1.5 transition-colors"
                >
                  <span>Open in YouTube</span>
                  <ExternalLink className="w-3.5 h-3.5 opacity-70" />
                </a>
                <button
                  onClick={closeVideoModal}
                  className="w-8 h-8 rounded-lg hover:bg-gray-200/70 flex items-center justify-center text-gray-500 hover:text-gray-900 transition-colors"
                  aria-label="Close video"
                >
                  <X className="w-5 h-5" />
                </button>
              </div>
            </div>

            <div className="p-3 bg-black flex items-center justify-center">
              <div className="w-full aspect-video rounded-xl overflow-hidden shadow-lg bg-gray-950">
                <iframe
                  src={`https://www.youtube.com/embed/${videoModal.videoId}?autoplay=1&rel=0`}
                  title={videoModal.title}
                  allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                  allowFullScreen
                  className="w-full h-full border-0"
                />
              </div>
            </div>
          </div>
        </div>
      )}
    </DashboardLayout>
  )
}

export default MyApplications
