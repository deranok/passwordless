<?php ?>
:root {
  --brand-1: #2debcf;
  --dark-1: #124036;
  --light-1: #d9eeec;
}

#login_submit {
  background-color: var(--brand-1);
}

#login_submit:hover {
  background-color: #31bea8;
}

.focus\:no-border:focus {
  border-width: 0px;
  outline: none;
}

.focus\:no-border:focus-visible {
  border-width: 0px;
  outline: none;
}

.hover\:cursor-pointer:hover {
  cursor: pointer;
}


/* article section */
.-b-article-section {
  
}

.-b-article-section > h2 {
  font-size: var(--u-fsize-5);
  color: var(--dark-1);
  margin-bottom: var(--u-s-2);
}

.-b-article-section > * {
  margin-top: 0px;
  margin-bottom: 0px;
}

.-b-article-section > * + h2 {
  margin-top: var(--u-s-4);
}

.-b-article-section p + p, .-b-article-section li + li {
  margin-top: var(--u-s-2);
}

.-b-article-section p, .-b-article-section ul, .-b-article-section p li {
  font-size: var(--u-fsize-3);
  color: #0c1f1c;
  line-height: 1.55;
}

.-b-article-section ul {
  padding-left: var(--u-s-4);
}

.-b-article-section ul::marker {
  margin-left: var(--u-fsize-1);
}



#associated_addresses li+li::before {
  content: '';
  display: block;
  width: 100%;
  margin-top: var(--u-s-4);
  padding-top: var(--u-s-4);
  border-top: 1px solid #c4e4e0;
}

#associated_addresses li>*:first-child {
  padding-left: var(--u-s-4);
  padding-right: var(--u-s-4);
}

#associated_addresses svg:hover {
  fill: var(--u-color-red-5);
}

.-u-spinning {
  animation: 2s linear spin infinite;
}

@keyframes spin {
  0% {
    transform: rotate(0deg);
  }

  50% {
    transform: rotate(180deg);
  }
  
  100% {
    transform: rotate(360deg)
  }
}

/* htmx indicator */
.active-indicator {
  display: none;
}

.htmx-request .active-indicator{
    display:unset;
}
.htmx-request.htmx-indicator{
    display:unset;
}

.htmx-request .default-indicator{
    display:none;
}

.htmx-request.default-indicator{
    display:none;
}

/* skeleton loader */
.-b-skeleton-loader{
  animation: 0.9s linear skeleton-bg infinite;
}

@keyframes skeleton-bg {
  0% {
    background-color: var(--bg-from);
  }
  
  50% {
    background-color: var(--bg-to);
  }
  
  100% {
    background-color: var(--bg-from);
  }
}
